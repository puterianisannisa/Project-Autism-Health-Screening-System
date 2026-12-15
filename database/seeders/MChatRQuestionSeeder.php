<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MChatRQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reverseQuestions = [2,5,12];//Yes for q2,5,12 is 1 point and other questions one point for No answers

        $questions = [
            [1, "If you point at something across the room, does your child look at it?(For Example, if you point at a toy or an animal, does your child look at the toy or animal?)","Joint Attention"],
            [2, "Have you ever wondered if your child might be deaf?","Auditoy / Sensory"],
            [3,"Does your child play pretend or make-believe?(For Example, pretend to drink from an empty cup, pretend to talk on a phone, or pretend to feed a doll or stuffed animal?)","Pretend Play"],
            [4,"Does your child like climbing on things?(For Example, furniture, playground equipment, or stairs)","Motor"],
            [5,"Does your child make unusual finger movements near his or her eyes?(For Example, does your child wiggle his or her fingers close to his or her eyes?)","Repetitive Behavior"],
            [6,"Does your child point with one finger to ask for something or to get help?(For Example, pointing to a snack or toy that is out of reach","Proto-imperative Pointing"],
            [7,"Does your child point with one finger to show you something interesting?(For Example, pointing to an airplane in the sky or a big truck in the road)","Proto-declarative Pointing"],
            [8,"Is your child interested in other children?(For Example, does your child watch other children, smile at them, or go to them?)","Social Interest"],
            [9,"Does your child show you things by bringing them to you or holding them up for you to see — not to get help, but just to share?(For Example, showing you a flower, a stuffed animal, or a toy truck)","Social Sharing"],
            [10,"Does your child respond when you call his or her name?(For Example, does he or she look up, talk or babble, or stop what he or she is doing when you call his or her name?)","Response to Name"],
            [11,"When you smile at your child, does he or she smile back at you?","Social Smiling"],
            [12,"Does your child get upset by everyday noises?(For Example, does your child scream or cry to noise such as a vacuum cleaner or loud music?)","Sensory Sentivity"],
            [13,"Does your child walk?","Motor"],
            [14,"Does your child look you in the eye when you are talking to him or her, playing with him or her, or dressing him or her?","Eye Contact"],
            [15,"Does your child try to copy what you do?(For Example, wave bye-bye, clap, or make a funny noise when you do)","Imitation"],
            [16,"If you turn your head to look at something, does your child look around to see what you are looking at?","Following Gaze"],
            [17,"Does your child try to get you to watch him or her?(For Example, does your child look at you for praise, or say “look” or “watch me”?)","Attention Seeking"],
            [18,"Does your child understand when you tell him or her to do something?(For Example, if you don't point, can your child understand “put the book on the chair” or “bring me the blanket”?)","Receptive Language"],
            [19,"If something new happens, does your child look at your face to see how you feel about it?(For Example, if he or she hears a strange or funny noise, or sees a new toy, will he or she look at your face?)","Social Referencing"],
            [20,"Does your child like movement activities?(For Example, being swung or bounced on your knee)","Motor/Sensory"]

            ];

        foreach ($questions as [$qNo, $qText, $domain]) {
            DB::table('m_chat_r_questions')->updateOrInsert(
                ['q_no' => $qNo],
                [
                    'q_text' => $qText,
                    'scoring_rule' => in_array($qNo, $reverseQuestions, true) ? 'reverse' : 'normal',
                    'domain_category' => $domain,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
