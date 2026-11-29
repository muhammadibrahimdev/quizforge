<?php

namespace App\Services;

use App\Models\Quiz;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class QuizGeneratorService
{
    /** Returns how many questions were added to the quiz. */
    public function generate(Quiz $quiz, string $instructions, int $count, array $types, string $difficulty): int
    {
        set_time_limit(240);

        $models = config('services.groq.models');
        $batches = (int) ceil($count / 10);
        $added = 0;
        $titles = [];
        $lastError = null;

        for ($i = 0; $i < $batches; $i++) {
            $size = min(10, $count - ($i * 10));
            $items = null;

            // each batch starts on a different model; if one fails, try the next
            for ($k = 0; $k < count($models); $k++) {
                $model = $models[($i + $k) % count($models)];

                try {
                    $items = $this->callGroq($model, $instructions, $size, $types, $difficulty, $titles);
                    break;
                } catch (RuntimeException $e) {
                    $lastError = $e;
                }
            }

            if ($items === null) {
                break; // every model failed for this batch, keep what we already saved
            }

            $clean = $this->clean($items, $types, $size);

            if ($clean) {
                $this->save($quiz, $clean);
                $added += count($clean);

                foreach ($clean as $q) {
                    $titles[] = mb_substr($q['body'], 0, 100);
                }
            }
        }

        if ($added === 0) {
            throw $lastError ?? new RuntimeException('The AI did not return usable questions. Try again with a clearer prompt.');
        }

        return $added;
    }

    private function callGroq(string $model, string $instructions, int $count, array $types, string $difficulty, array $existing): array
    {
        $key = config('services.groq.key');
        if (!$key) {
            throw new RuntimeException('AI is not configured on the server.');
        }

        $system = <<<'TXT'
You write quiz questions for teachers. Reply with JSON only, no other text, in exactly this shape:
{"questions":[
 {"type":"mcq","body":"...","options":["...","...","...","..."],"correct_index":0,"explanation":"..."},
 {"type":"true_false","body":"...","tf_answer":"true","explanation":"..."},
 {"type":"short","body":"...","model_answer":"...","keywords":["word1","word2","word3"],"explanation":"..."}
]}
Rules:
- mcq: exactly 4 different options and exactly one correct. correct_index is 0 to 3. Do not write "A)" or numbers inside the options.
- true_false: tf_answer is "true" or "false".
- short: model_answer is 1 to 3 sentences. keywords are 3 to 6 single lowercase words that any correct answer must contain.
- Questions must be clear, factually correct and not repeat each other.
- Write in the same language as the teacher's request.
TXT;

        $user = "Create {$count} questions. Allowed types: " . implode(', ', $types)
            . ". Difficulty: {$difficulty}.\nTeacher's request:\n" . $instructions;

        if ($existing) {
            $user .= "\n\nThese questions already exist. Do not repeat them or ask about the same thing:\n- "
                . implode("\n- ", $existing);
        }

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature' => 0.4,
            'max_tokens' => 3500,
            'response_format' => ['type' => 'json_object'],
        ];

        // gpt-oss models "think" before answering, and those tokens count toward the limit
        if (str_starts_with($model, 'openai/gpt-oss')) {
            $payload['reasoning_effort'] = 'low';
        }

        try {
            $response = Http::withToken($key)
                ->acceptJson()
                ->timeout(60)
                ->post(config('services.groq.url'), $payload);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach the AI service. Check the internet and try again.');
        }

        if ($response->status() === 429) {
            throw new RuntimeException('The AI is busy right now (free limit reached). Wait a minute and try again.');
        }

        if ($response->failed()) {
            Log::warning('Groq request failed', ['model' => $model, 'status' => $response->status(), 'body' => $response->body()]);
            throw new RuntimeException('The AI service returned an error. Please try again.');
        }

        $content = (string) $response->json('choices.0.message.content');
        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        $data = ($start !== false && $end !== false)
            ? json_decode(substr($content, $start, $end - $start + 1), true)
            : null;

        if (!is_array($data) || !isset($data['questions']) || !is_array($data['questions'])) {
            throw new RuntimeException('The AI reply was not in the expected format. Please try again.');
        }

        return $data['questions'];
    }
    /** Never trust the AI: check every question and drop the bad ones. */
    private function clean(array $items, array $types, int $max): array
    {
        $out = [];

        foreach ($items as $item) {
            if (count($out) >= $max) {
                break;
            }
            if (!is_array($item)) {
                continue;
            }

            $type = $item['type'] ?? null;
            $body = trim((string) ($item['body'] ?? ''));
            if (!in_array($type, $types, true) || $body === '') {
                continue;
            }

            $q = [
                'type' => $type,
                'body' => mb_substr($body, 0, 2000),
                'explanation' => mb_substr(trim((string) ($item['explanation'] ?? '')), 0, 2000) ?: null,
            ];

            if ($type === 'mcq') {
                $options = array_values(array_filter(array_map(
                    fn($o) => trim((string) $o),
                    (array) ($item['options'] ?? [])
                ), fn($o) => $o !== ''));
                $idx = $item['correct_index'] ?? null;

                if (
                    count($options) !== 4
                    || count(array_unique(array_map('mb_strtolower', $options))) !== 4
                    || !is_numeric($idx) || (int) $idx < 0 || (int) $idx > 3
                ) {
                    continue;
                }

                $q['options'] = array_map(fn($o) => mb_substr($o, 0, 500), $options);
                $q['correct'] = (int) $idx;
            } elseif ($type === 'true_false') {
                $answer = $item['tf_answer'] ?? null;
                $answer = is_bool($answer) ? ($answer ? 'true' : 'false') : strtolower(trim((string) $answer));

                if (!in_array($answer, ['true', 'false'], true)) {
                    continue;
                }
                $q['tf_answer'] = $answer;
            } else { // short
                $model = trim((string) ($item['model_answer'] ?? ''));
                $keywords = array_values(array_unique(array_filter(array_map(
                    fn($k) => mb_strtolower(trim((string) $k)),
                    (array) ($item['keywords'] ?? [])
                ))));

                if ($model === '' || count($keywords) < 2) {
                    continue;
                }

                $q['model_answer'] = mb_substr($model, 0, 2000);
                $q['keywords'] = array_slice($keywords, 0, 6);
            }

            $out[] = $q;
        }

        return $out;
    }

    private function save(Quiz $quiz, array $questions): void
    {
        DB::transaction(function () use ($quiz, $questions) {
            $position = (int) ($quiz->questions()->reorder()->max('position') ?? 0);

            foreach ($questions as $q) {
                $position++;

                $question = $quiz->questions()->create([
                    'type' => $q['type'],
                    'body' => $q['body'],
                    'marks' => $q['type'] === 'short' ? 2 : 1,
                    'position' => $position,
                    'model_answer' => $q['model_answer'] ?? null,
                    'keywords' => $q['keywords'] ?? null,
                    'explanation' => $q['explanation'],
                ]);

                if ($q['type'] === 'mcq') {
                    foreach ($q['options'] as $i => $text) {
                        $question->options()->create([
                            'body' => $text,
                            'is_correct' => $i === $q['correct'],
                            'position' => $i,
                        ]);
                    }
                } elseif ($q['type'] === 'true_false') {
                    foreach (['true' => 'True', 'false' => 'False'] as $value => $label) {
                        $question->options()->create([
                            'body' => $label,
                            'is_correct' => $value === $q['tf_answer'],
                            'position' => $value === 'true' ? 0 : 1,
                        ]);
                    }
                }
            }
        });
    }
}