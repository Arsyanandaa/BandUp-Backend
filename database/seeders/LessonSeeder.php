<?php

namespace Database\Seeders;

use App\Models\Lesson;
use Illuminate\Database\Seeder;

class LessonSeeder extends Seeder
{
    public function run(): void
    {
        $passage = 'Many students believe that studying longer always leads to better results. However, research shows that short, focused sessions with regular breaks improve memory and concentration.';
        $audio = 'http://192.168.18.20:8000/audio/campus-club.wav';

        $lessons = [
            [
                'title' => 'Focus',
                'skill' => 'reading',
                'level' => 1,
                'questions' => [
                    [
                        'passage' => $passage,
                        'audio_url' => null,
                        'prompt' => 'What is the main idea of the passage?',
                        'options' => [
                            ['Longer study sessions are always better.', false],
                            ['Focused sessions with breaks improve learning.', true],
                            ['Breaks make students forget what they learned.', false],
                            ['Memory does not affect exam results.', false],
                        ],
                    ],
                    [
                        'passage' => $passage,
                        'audio_url' => null,
                        'prompt' => 'According to the passage, what improves memory and concentration?',
                        'options' => [
                            ['Studying without breaks', false],
                            ['Short and focused sessions', true],
                            ['Sleeping less', false],
                            ['Skipping practice', false],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Campus Life',
                'skill' => 'listening',
                'level' => 1,
                'questions' => [
                    [
                        'passage' => null,
                        'audio_url' => $audio,
                        'prompt' => 'Which club does the student decide to join?',
                        'options' => [
                            ['The photography club', false],
                            ['The hiking club', false],
                            ['The debate club', true],
                            ['The music club', false],
                        ],
                    ],
                    [
                        'passage' => null,
                        'audio_url' => $audio,
                        'prompt' => 'Why does the student not choose the hiking club?',
                        'options' => [
                            ['It is full.', false],
                            ['He works at weekends.', true],
                            ['It is too expensive.', false],
                            ['He does not like walking.', false],
                        ],
                    ],
                    [
                        'passage' => null,
                        'audio_url' => $audio,
                        'prompt' => 'How much will the student pay?',
                        'options' => [
                            ['£5', false],
                            ['£10', true],
                            ['£15', false],
                            ['£50', false],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($lessons as $lessonData) {
            $lesson = Lesson::query()->firstOrCreate(
                [
                    'title' => $lessonData['title'],
                    'skill' => $lessonData['skill'],
                ],
                ['level' => $lessonData['level']],
            );

            if ($lesson->questions()->exists()) {
                continue;
            }

            foreach ($lessonData['questions'] as $questionData) {
                $question = $lesson->questions()->create([
                    'passage' => $questionData['passage'],
                    'audio_url' => $questionData['audio_url'],
                    'prompt' => $questionData['prompt'],
                ]);

                foreach ($questionData['options'] as [$text, $isCorrect]) {
                    $question->options()->create([
                        'text' => $text,
                        'is_correct' => $isCorrect,
                    ]);
                }
            }
        }
    }
}