<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class HomeChatAiService
{
    /**
     * @var array<int, string>
     */
    private array $scopeKeywords = [
        'system',
        'sistema',
        'campus',
        'security',
        'patrol',
        'checkpoint',
        'checkpoints',
        'qr',
        'scan',
        'scanner',
        'geofence',
        'gps',
        'location',
        'distance',
        'radius',
        'incident',
        'incidents',
        'schedule',
        'schedules',
        'assignment',
        'assignments',
        'guard',
        'supervisor',
        'admin',
        'dashboard',
        'analytics',
        'report',
        'reports',
        'checklist',
        'login',
        'log in',
        'sign in',
        'signin',
        'register',
        'registration',
        'account',
        'credentials',
        'map',
        'openlayers',
        'open layers',
        'laravel',
        'role',
        'roles',
        'upload',
        'image',
        'photo',
        'history',
        'logs',
        'password',
        'seed',
        'seeder',
        'database',
    ];

    /**
     * @var array<int, string>
     */
    private array $greetingKeywords = [
        'hi',
        'hello',
        'hey',
        'good morning',
        'good afternoon',
        'good evening',
        'kamusta',
        'kumusta',
        'yo',
    ];

    /**
     * @var array<int, string>
     */
    private array $gratitudeKeywords = [
        'thanks',
        'thank you',
        'salamat',
        'ty',
    ];

    /**
     * @var array<int, string>
     */
    private array $farewellKeywords = [
        'bye',
        'goodbye',
        'paalam',
        'see you',
    ];

    /**
     * @var array<int, string>
     */
    private array $smallTalkKeywords = [
        'how are you',
        'how r u',
        'how are u',
        'kumusta ka',
        'kamusta ka',
        'what is your name',
        'what\'s your name',
        'who are you',
        'ano pangalan mo',
        'anong pangalan mo',
        'what\'s up',
        'sup',
        'musta',
        'joke',
        'stressed',
        'stress',
        'tired',
        'bored',
    ];

    /**
     * @var array<int, string>
     */
    private array $casualKeywords = [
        'are you there',
        'you there',
        'online ka',
        'what are you doing',
        'anong ginagawa mo',
        'ano ginagawa mo',
        'what do you do',
        'who made you',
        'who created you',
        'sino gumawa sayo',
        'sino gumawa sa iyo',
        'can we chat',
        'usap tayo',
        'chika',
        'kwentuhan',
        'good night',
        'goodmorning',
        'good morning',
        'good afternoon',
        'good evening',
        'okay',
        'sige',
        'nice',
        'cool',
        'hahaha',
        'haha',
        'hehe',
        'lol',
        'lmao',
    ];

    /**
     * @return array{allowed: bool, source: string, model: ?string, answer: string}
     */
    public function answer(string $question, array $conversationHistory = []): array
    {
        $normalizedQuestion = $this->normalize($question);
        $historyMessages = $this->sanitizeHistory($conversationHistory);

        if ($normalizedQuestion === '') {
            return [
                'allowed' => true,
                'source' => 'local',
                'model' => null,
                'answer' => 'Hi. Ask me about this system: login, guard registration, QR scan, schedules, incidents, analytics, or reports.',
            ];
        }

        if ($this->isGreeting($normalizedQuestion)) {
            return [
                'allowed' => true,
                'source' => 'local',
                'model' => null,
                'answer' => "Hi! I'm your Campus Patrol AI Assistant. I can help with login/register, QR scanning, schedules, incidents, analytics, and reports.",
            ];
        }

        if ($this->isGratitude($normalizedQuestion)) {
            return [
                'allowed' => true,
                'source' => 'local',
                'model' => null,
                'answer' => 'You are welcome. Ask anytime if you need help with the system.',
            ];
        }

        if ($this->isFarewell($normalizedQuestion)) {
            return [
                'allowed' => true,
                'source' => 'local',
                'model' => null,
                'answer' => 'Sure. See you later. Stay safe on patrol.',
            ];
        }

        if ($this->isCapabilityQuestion($normalizedQuestion)) {
            return [
                'allowed' => true,
                'source' => 'local',
                'model' => null,
                'answer' => "I can help with:\n- Login and registration\n- Google guard registration\n- QR checkpoint scan flow\n- GPS location capture\n- Patrol schedules/checklist\n- Incident reporting and images\n- Analytics and reports",
            ];
        }

        if ($this->isSmallTalk($normalizedQuestion)) {
            return [
                'allowed' => true,
                'source' => 'local',
                'model' => null,
                'answer' => $this->buildSmallTalkReply($normalizedQuestion),
            ];
        }

        if ($this->isCasualConversation($normalizedQuestion)) {
            return [
                'allowed' => true,
                'source' => 'local',
                'model' => null,
                'answer' => $this->buildCasualReply($normalizedQuestion),
            ];
        }

        $isSystemFollowUp = $this->isLikelySystemFollowUp($normalizedQuestion, $historyMessages);
        if (! $this->isSystemQuestion($normalizedQuestion) && ! $isSystemFollowUp) {
            return [
                'allowed' => false,
                'source' => 'guardrail',
                'model' => null,
                'answer' => $this->outOfScopeMessage(),
            ];
        }

        $apiKey = (string) config('services.openai.api_key');
        $model = (string) config('services.openai.model', 'gpt-4o-mini');

        if ($apiKey === '') {
            return [
                'allowed' => true,
                'source' => 'fallback',
                'model' => null,
                'answer' => $this->buildFallbackAnswer($normalizedQuestion),
            ];
        }

        try {
            $messages = array_merge(
                [[
                    'role' => 'system',
                    'content' => 'You are the official assistant for a Campus Security Patrol Monitoring System. Be warm, conversational, and concise. Casual conversation is allowed (greetings, small talk, thanks, light encouragement), but keep it brief then guide back to system help when possible. Primary expertise topics: login/register, Google guard registration, user roles, QR checkpoint scanning, GPS location capture, schedules, checklist, incidents, analytics, reports, dashboard, and maps. Note: geofence validation is currently disabled in this build. If user asks unrelated deep topics, politely decline and redirect to system topics. Keep responses practical and in the user\'s language style.',
                ]],
                $historyMessages,
                [[
                    'role' => 'user',
                    'content' => $question,
                ]]
            );

            $response = Http::timeout(25)
                ->withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.35,
                    'messages' => $messages,
                ]);

            if (! $response->successful()) {
                return [
                    'allowed' => true,
                    'source' => 'fallback',
                    'model' => null,
                    'answer' => $this->buildFallbackAnswer($normalizedQuestion),
                ];
            }

            $answer = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
            if ($answer === '') {
                return [
                    'allowed' => true,
                    'source' => 'fallback',
                    'model' => null,
                    'answer' => $this->buildFallbackAnswer($normalizedQuestion),
                ];
            }

            return [
                'allowed' => true,
                'source' => 'ai',
                'model' => $model,
                'answer' => $answer,
            ];
        } catch (Throwable) {
            return [
                'allowed' => true,
                'source' => 'fallback',
                'model' => null,
                'answer' => $this->buildFallbackAnswer($normalizedQuestion),
            ];
        }
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    private function isSystemQuestion(string $question): bool
    {
        return $this->containsAny($question, $this->scopeKeywords);
    }

    private function outOfScopeMessage(): string
    {
        return 'I can chat a little, but I mainly help with this system. Ask me about login, guard registration, QR scan flow, schedules, incidents, analytics, and reports.';
    }

    private function buildFallbackAnswer(string $question): string
    {
        if ($this->isGreeting($question)) {
            return "Hi! I can help you with this system.\nTry asking:\n- How do I scan a checkpoint?\n- How can a guard create an account?\n- How does scan validation work?";
        }

        if ($this->isCapabilityQuestion($question)) {
            return "I can help with:\n- Login and registration\n- Google guard registration\n- QR scanning and checkpoint verification\n- GPS location capture\n- Schedules, checklist, and incidents\n- Analytics and reports";
        }

        if ($this->isSmallTalk($question)) {
            return $this->buildSmallTalkReply($question);
        }

        if ($this->isCasualConversation($question)) {
            return $this->buildCasualReply($question);
        }

        if ($this->containsAny($question, ['credentials', 'credential', 'account'])) {
            return "Account policy:\n- Supervisor/Admin account is pre-registered by the administrator.\n- Guard accounts must register first (manual form or Continue with Google).\n\nIf registration/login fails, check your .env database settings, then run:\n- php artisan migrate --seed\n- php artisan config:clear\n- php artisan cache:clear\n\nAvoid php artisan migrate:fresh --seed in production/demo data because it deletes existing records.";
        }

        if ($this->containsAny($question, ['scan', 'qr', 'checkpoint'])) {
            return "Guard scan flow:\n1. Open Scan Checkpoint page.\n2. Allow camera and location.\n3. Scan the checkpoint QR code.\n4. System validates assignment and patrol time, then records GPS coordinates.\n5. If valid, patrol log is saved and checklist is enabled.";
        }

        if ($this->containsAny($question, ['geofence', 'gps', 'distance', 'radius'])) {
            return 'Geofence validation is currently disabled in this build. The system still records guard GPS coordinates during scan and validates checkpoint assignment/time.';
        }

        if ($this->containsAny($question, ['incident', 'upload', 'image'])) {
            return 'Guards can create incident reports with title, category, description, location, and image upload. Supervisors can review details and update status (pending, reviewed, resolved).';
        }

        if ($this->containsAny($question, ['schedule', 'assigned'])) {
            return 'Supervisors create patrol schedules and assign checkpoints to guards. Guards can view assigned schedules and complete patrol checkpoints during their shift.';
        }

        if ($this->containsAny($question, ['analytics', 'report'])) {
            return 'Supervisor analytics shows incident trends, top reported checkpoints, and patrol completion metrics. Reports can be filtered by date, guard, checkpoint, and status.';
        }

        if ($this->containsAny($question, ['register', 'login'])) {
            return 'Use Login for existing accounts. Register creates a guard account, and guards can also use Continue with Google. After login, users are redirected by role: supervisor to admin dashboard, guard to guard dashboard.';
        }

        if ($this->containsAny($question, ['map', 'openlayers'])) {
            return 'The system map uses OpenLayers with Google Satellite tiles. It visualizes checkpoint locations and recent scan points for supervisor monitoring.';
        }

        return "I can help with this system: login/register, Google guard registration, QR scanning, schedules, checklist, incident reporting, analytics, reports, and maps.\n\nTell me which part you want to do first.";
    }

    private function buildSmallTalkReply(string $question): string
    {
        if ($this->containsAny($question, ['how are you', 'how r u', 'how are u', 'kumusta ka', 'kamusta ka', 'musta'])) {
            return $this->pickReply($question, [
                "I'm doing great, thanks for asking. Ready to help with your patrol system anytime.",
                "I'm good and online. We can continue with your patrol workflow whenever you're ready.",
                "Doing well. If you want, I can walk you step-by-step through any system task.",
            ]);
        }

        if ($this->containsAny($question, ['what is your name', 'what\'s your name', 'who are you', 'ano pangalan mo', 'anong pangalan mo'])) {
            return "I'm your Campus Patrol AI Assistant. I help with login, scanning, incidents, analytics, and reports.";
        }

        if ($this->containsAny($question, ['joke'])) {
            return $this->pickReply($question, [
                "Quick one: Why did the guard scan twice? The first was blurry, the second was legendary.",
                "Patrol joke: QR said 'I am valid', GPS said 'I have receipts'.",
                "Here's one: The checkpoint told the guard, 'Scan clean, go home early.'",
            ]);
        }

        if ($this->containsAny($question, ['stressed', 'stress', 'tired', 'bored'])) {
            return "I hear you. Let's make it lighter, one task at a time. Tell me the exact part you're doing now and I'll guide you fast.";
        }

        return "Nice to chat with you. If you're ready, tell me what part of the system you want to work on next.";
    }

    private function buildCasualReply(string $question): string
    {
        if ($this->containsAny($question, ['are you there', 'you there', 'online ka'])) {
            return "Yes, I'm here and ready. We can chat casually or jump straight to your system task.";
        }

        if ($this->containsAny($question, ['what are you doing', 'anong ginagawa mo', 'ano ginagawa mo'])) {
            return "I'm here assisting your Campus Patrol project. If you want, we can continue with any feature or bug you're working on.";
        }

        if ($this->containsAny($question, ['who made you', 'who created you', 'sino gumawa sayo', 'sino gumawa sa iyo'])) {
            return "I was configured as your Campus Patrol AI Assistant to support your capstone workflow and system questions.";
        }

        if ($this->containsAny($question, ['can we chat', 'usap tayo', 'chika', 'kwentuhan'])) {
            return "Of course. I'm game for light chat, and I can also help immediately once you switch back to system tasks.";
        }

        if ($this->containsAny($question, ['good morning', 'goodmorning'])) {
            return "Good morning. Ready na ako to help with your patrol system today.";
        }

        if ($this->containsAny($question, ['good afternoon'])) {
            return "Good afternoon. If may next task ka, guide kita step-by-step.";
        }

        if ($this->containsAny($question, ['good evening', 'good night'])) {
            return "Good evening. We can keep this quick and productive for your project.";
        }

        if ($this->containsWholeWordAny($question, ['ok', 'okay', 'sige'])) {
            return "Perfect. Tell me your next step and I'll help you finish it fast.";
        }

        if ($this->containsAny($question, ['hahaha', 'haha', 'hehe', 'lol', 'lmao'])) {
            return "I like the energy. When you're ready, send the next task and we'll tackle it.";
        }

        if ($this->containsAny($question, ['nice', 'cool'])) {
            return "Nice one. We can keep improving the system until you're fully satisfied.";
        }

        return "I'm here with you. You can chat casually, or ask anything about login, QR scanning, incidents, analytics, and reports.";
    }

    /**
     * @param array<int, string> $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function isGreeting(string $question): bool
    {
        return $this->containsWholeWordAny($question, $this->greetingKeywords);
    }

    private function isGratitude(string $question): bool
    {
        return $this->containsWholeWordAny($question, $this->gratitudeKeywords);
    }

    private function isFarewell(string $question): bool
    {
        return $this->containsWholeWordAny($question, $this->farewellKeywords);
    }

    private function isCapabilityQuestion(string $question): bool
    {
        return $this->containsAny($question, [
            'help',
            'tulong',
            'what can you do',
            'ano kaya mo',
            'anong kaya mo',
            'what do you do',
            'about you',
            'who are you',
        ]);
    }

    private function isSmallTalk(string $question): bool
    {
        return $this->containsAny($question, $this->smallTalkKeywords);
    }

    private function isCasualConversation(string $question): bool
    {
        if ($this->containsAny($question, $this->casualKeywords)) {
            return true;
        }

        if ($this->containsWholeWordAny($question, ['ok', 'okay', 'sige'])) {
            return true;
        }

        $mentionsAssistant = preg_match('/\b(you|your|u|ikaw|ka|mo|assistant|ai)\b/u', $question) === 1;
        $isShortPrompt = mb_strlen($question) <= 70;
        if ($mentionsAssistant && $isShortPrompt && ! $this->isSystemQuestion($question)) {
            return true;
        }

        return false;
    }

    /**
     * @param array<int, array{role: string, content: string}> $historyMessages
     */
    private function isLikelySystemFollowUp(string $question, array $historyMessages): bool
    {
        if (mb_strlen($question) > 80) {
            return false;
        }

        if (! preg_match('/\b(it|that|this|there|then|next|how about|paano naman|what about)\b/u', $question)) {
            return false;
        }

        if (count($historyMessages) === 0) {
            return false;
        }

        $recentUserMessages = array_values(array_filter($historyMessages, static fn (array $item): bool => $item['role'] === 'user'));
        $lastUserMessage = end($recentUserMessages);
        if (! is_array($lastUserMessage)) {
            return false;
        }

        return $this->isSystemQuestion($this->normalize($lastUserMessage['content'] ?? ''));
    }

    /**
     * @param array<int, mixed> $history
     * @return array<int, array{role: string, content: string}>
     */
    private function sanitizeHistory(array $history): array
    {
        $messages = [];
        foreach ($history as $item) {
            if (! is_array($item)) {
                continue;
            }

            $role = (string) ($item['role'] ?? '');
            $content = trim((string) ($item['content'] ?? ''));
            if (! in_array($role, ['user', 'assistant'], true) || $content === '') {
                continue;
            }

            $messages[] = [
                'role' => $role,
                'content' => mb_substr($content, 0, 500),
            ];
        }

        return array_slice($messages, -8);
    }

    /**
     * @param array<int, string> $needles
     */
    private function containsWholeWordAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            $pattern = '/\b'.preg_quote($needle, '/').'\b/u';
            if (preg_match($pattern, $haystack) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, string> $options
     */
    private function pickReply(string $seed, array $options): string
    {
        if (count($options) === 0) {
            return '';
        }

        $index = abs(crc32($seed)) % count($options);

        return $options[$index];
    }
}
