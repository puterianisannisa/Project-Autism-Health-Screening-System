<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class NavigatorCase extends Model
{
    protected $fillable = ['owner', 'scenario', 'started', 'child_id', 'screening_id'];

    protected function casts(): array
    {
        return ['saved' => 'array', 'seen' => 'array', 'requests' => 'array'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(NavigatorEntry::class);
    }

    public function day(): int
    {
        return $this->started ? 1 + $this->demo_offset + (int) Carbon::parse($this->started, 'Asia/Kuala_Lumpur')->diffInDays(today('Asia/Kuala_Lumpur')) : 0;
    }

    public function pending(int $day): array
    {
        $pending = [];
        foreach ($this->entries->sortBy('day') as $entry) {
            if ($entry->day >= $day) {
                break;
            }
            foreach ($entry->answers as $id => $answer) {
                unset($pending[$id]);
                if ($answer['confidence'] === 'Low' || $answer['value'] === 'No opportunity') {
                    $pending[$id] = true;
                }
            }
        }

        return array_keys($pending);
    }

    public function questions(int $day): array
    {
        $base = [($day * 2 - 2) % 14, ($day * 2 - 1) % 14];

        return array_slice(array_values(array_unique([...$this->pending($day), ...$base])), 0, 3);
    }

    public function journalSummary(): array
    {
        $groups = [
            'Communication' => ['Gestures', 'Communication'],
            'Social interaction' => ['Sharing attention', 'Connection'],
            'Play' => ['Play'],
            'Understanding' => ['Understanding', 'Imitation', 'Learning'],
        ];
        $rows = array_fill_keys(array_keys($groups), ['Yes' => 0, 'No' => 0, 'No opportunity' => 0]);
        $weeks = [1 => ['days' => 0, 'responses' => 0, 'uncertain' => 0], 2 => ['days' => 0, 'responses' => 0, 'uncertain' => 0]];
        $negative = [];

        $byCategory = array_fill_keys(array_keys($groups), []);
        foreach ($this->entries->sortBy('day') as $entry) {
            $week = $entry->day <= 7 ? 1 : 2;
            $weeks[$week]['days']++;
            foreach ($entry->answers as $id => $answer) {
                [$topic] = config("navigator.questions.$id");
                foreach ($groups as $group => $topics) {
                    if (in_array($topic, $topics, true)) {
                        $rows[$group][$answer['value']]++;
                        $byCategory[$group][] = ['id' => $id, 'day' => $entry->day, ...$answer];
                        break;
                    }
                }
                $weeks[$week]['responses']++;
                if ($answer['confidence'] === 'Low') {
                    $weeks[$week]['uncertain']++;
                } elseif ($answer['value'] === 'Yes') {

                    unset($negative[$id]);
                } elseif ($answer['value'] === 'No') {
                    $negative[$id][] = $entry->day;
                }
            }
        }
        $repeated = array_filter($negative, fn ($days) => count($days) >= 2);

        $insights = [];
        foreach ($byCategory as $category => $observations) {
            if ($observations !== []) {
                $insights[$category] = $this->categoryInsight($observations, $repeated);
            }
        }

        return compact('rows', 'weeks', 'repeated', 'insights');
    }

    /**
     * @param  list<array{id:int,day:int,value:string,confidence:?string}>  $observations
     * @param  array<int,list<int>>  $repeated
     * @return array{topic:string,day:int,description:string,tip:string,confidence:array}
     */
    private function categoryInsight(array $observations, array $repeated): array
    {
        $counts = ['Low' => 0, 'Medium' => 0, 'High' => 0];
        $latest = [];
        $seen = [];
        foreach ($observations as $item) {
            $id = $item['id'];
            unset($latest[$id]);
            $latest[$id] = $item;
            if ($item['value'] !== 'No opportunity') {
                $counts[$item['confidence']]++;
                if ($item['confidence'] !== 'Low') {
                    $seen[$id][$item['value']] = true;
                }
            }
        }

        $recent = collect(array_reverse($latest));
        $focus = $recent->first(fn ($item) => isset($repeated[$item['id']]))
            ?? $recent->first(fn ($item) => $item['confidence'] === 'Low' || $item['value'] === 'No opportunity')
            ?? $recent->first();
        $id = $focus['id'];
        $tip = config("navigator.observationTips.$id");
        $description = match (true) {
            $focus['value'] === 'No opportunity' => 'There was no chance to observe this on that day. It does not count as a “No”.',
            $focus['confidence'] === 'Low' => 'You marked “'.$focus['value'].'” with low confidence. One more everyday example may help clarify what you saw.',
            isset($repeated[$id]) => 'You recorded “No” on '.count($repeated[$id]).' separate days with medium or high confidence. Note what was similar on those days.',
            count($seen[$id] ?? []) > 1 => 'You recorded both “Yes” and “No” for this question. Compare the setting and who was there each time.',
            $focus['confidence'] === 'Medium' => 'You marked “'.$focus['value'].'” with medium confidence. Try noticing the same activity again in a familiar setting.',
            $focus['value'] === 'Yes' => 'You felt confident you saw this. Note what helped your child take part.',
            default => 'You felt confident this did not happen in that moment. Another setting may be different.',
        };

        return [
            'topic' => $tip['topic'], 'day' => $focus['day'], 'description' => $description,
            'tip' => $focus['value'] === 'Yes' && $focus['confidence'] !== 'Low' ? $tip['yes'] : $tip['observe'],
            'confidence' => $counts,
        ];
    }

    public function awaitingFeedback(): Collection
    {
        return collect($this->requests ?? [])->filter(fn ($share) => isset($share['sent'],$share['id']) && ! isset($share['reply']) && ! isset($share['revoked']));
    }

    public function simulatedReply(array $share): array
    {
        $risk = $share['report']['likelihood'] ?? null;
        $assessment = match ($risk) {
            'High' => 'Your child’s screening report indicates a high likelihood. A screening score alone cannot establish a diagnosis.',
            'Moderate' => 'Your child’s screening result suggests that some answers need clarification in a follow-up interview.',
            'Low' => 'Your child’s screening result is in the low likelihood range. It is still useful to discuss anything that concerns you about their development.',
            default => 'The shared information alone cannot establish your child’s developmental status.',
        };
        if (isset($share['journal'])) {
            $missed = array_sum(array_column($share['journal'], 'No opportunity'));
            $assessment .= ' Your summary covers '.$share['days'].' of 14 days. '.($missed ? $missed.' responses were marked “No opportunity”. These do not mean your child was unable to do the activity.' : 'Examples from everyday play can help us understand the recorded answers.');
        }

        return [
            'at' => Carbon::createFromTimestamp($share['sent'], 'Asia/Kuala_Lumpur')->addDay()->format('d M Y H:i'),
            'assessment' => $assessment,
            'appointment' => match ($risk) {
                'High' => 'Prompt evaluation recommended','Moderate' => 'Follow-up appointment recommended',default => 'Discuss at a routine visit, or sooner if concerned'
            },
            'next' => match ($risk) {
                'High' => 'Contact a healthcare professional promptly to arrange a developmental evaluation and discuss early intervention. Bring the screening report.',
                'Moderate' => 'Ask for the M-CHAT-R follow-up interview. Bring examples of how your child responds to gestures and familiar requests.',
                default => 'Note how your child asks for help during play or meals. Contact their doctor without waiting if you have concerns or notice lost skills.',
            },
        ];
    }

    public function alerts(): Collection
    {
        $day = $this->day();
        $list = collect();
        foreach ($this->requests ?? [] as $share) {
            if (isset($share['reply'])) {
                $list['feedback-'.$share['id']] = 'New demo feedback from '.config('navigator.places.'.$share['clinic'].'.0').'.';
            }
        }
        if ($this->entries->contains('concern', true) || in_array($this->scenario, ['high', 'moderate'])) {
            $list['support'] = 'Professional support is available. Review your next steps.';
        }
        if ($day && $this->reminder && $day <= 14) {
            if ($day > 1 && ! $this->entries->contains('day', $day - 1)) {
                $list['missed'.$day] = 'Yesterday was missed. You can pick up with today’s questions.';
            }
            if (! $this->entries->contains('day', $day)) {
                if ($this->pending($day)) {
                    $list['repeat'.$day] = 'An uncertain observation is ready to revisit.';
                }
                if ($this->demo_offset || now('Asia/Kuala_Lumpur')->format('H:i') >= $this->reminder) {
                    $list['due'.$day] = 'Your daily check-in is ready.';
                }
            }
        }
        if ($day > 14 || $this->entries->count() === 14) {
            $list['summary'] = 'Your 14-day summary is ready to review.';
        }

        return $list;
    }
}
