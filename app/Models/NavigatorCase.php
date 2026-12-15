<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class NavigatorCase extends Model
{
    protected $fillable = ['owner', 'scenario', 'started'];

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
        $positive = [];
        foreach ($this->entries->sortBy('day') as $entry) {
            $week = $entry->day <= 7 ? 1 : 2;
            $weeks[$week]['days']++;
            foreach ($entry->answers as $id => $answer) {
                [$topic,$prompt] = config("navigator.questions.$id");
                foreach ($groups as $group => $topics) {
                    if (in_array($topic, $topics, true)) {
                        $rows[$group][$answer['value']]++;
                        break;
                    }
                }
                $weeks[$week]['responses']++;
                if ($answer['confidence'] === 'Low') {
                    $weeks[$week]['uncertain']++;
                } elseif ($answer['value'] === 'Yes') {
                    $positive[$id] = $prompt;
                    unset($negative[$id]);
                } elseif ($answer['value'] === 'No') {
                    $negative[$id][] = $entry->day;
                }
            }
        }
        $repeated = array_filter($negative, fn ($days) => count($days) >= 2);

        return compact('rows', 'weeks', 'repeated', 'positive');
    }

    public function awaitingFeedback(): Collection
    {
        return collect($this->requests ?? [])->filter(fn ($share) => isset($share['sent'],$share['id']) && ! isset($share['reply']) && ! isset($share['revoked']));
    }

    public function simulatedReply(array $share): array
    {
        $risk = $share['report']['likelihood'] ?? null;
        $assessment = match ($risk) {
            'High' => 'Adam’s screening report indicates a high likelihood. A screening score alone cannot establish a diagnosis.',
            'Moderate' => 'Adam’s screening result suggests that some answers need clarification in a follow-up interview.',
            'Low' => 'Adam’s screening result is in the low likelihood range. It is still useful to discuss anything that concerns you about his development.',
            default => 'The shared information alone cannot establish Adam’s developmental status.',
        };
        if (isset($share['journal'])) {
            $missed = array_sum(array_column($share['journal'], 'No opportunity'));
            $assessment .= ' Your summary covers '.$share['days'].' of 14 days. '.($missed ? $missed.' responses were marked “No opportunity”. These do not mean Adam was unable to do the activity.' : 'Examples from everyday play can help us understand the recorded answers.');
        }

        return [
            'at' => Carbon::createFromTimestamp($share['sent'], 'Asia/Kuala_Lumpur')->addDay()->format('d M Y H:i'),
            'assessment' => $assessment,
            'appointment' => match ($risk) {
                'High' => 'Prompt evaluation recommended','Moderate' => 'Follow-up appointment recommended',default => 'Discuss at a routine visit, or sooner if concerned'
            },
            'next' => match ($risk) {
                'High' => 'Contact a healthcare professional promptly to arrange a developmental evaluation and discuss early intervention. Bring the screening report.',
                'Moderate' => 'Ask for the M-CHAT-R follow-up interview. Bring examples of how Adam responds to gestures and familiar requests.',
                default => 'Note how Adam asks for help during play or meals. Contact his doctor without waiting if you have concerns or notice lost skills.',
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
