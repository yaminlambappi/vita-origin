<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\StudioChatbot;
use App\Support\StudioAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class ChatbotController extends Controller
{
    public function conversation(Request $request): JsonResponse
    {
        abort_unless(StudioAssistant::enabled(), 404);

        return response()->json(['turns' => Cache::get('assistant:thread:' . $request->session()->getId(), [])], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function __invoke(Request $request, StudioChatbot $chatbot, StudioAssistant $assistant): JsonResponse
    {
        $isAssistant = $request->routeIs('storefront.assistant.message');
        if ($isAssistant && ! StudioAssistant::enabled()) {
            return $this->respond('The assistant is offline. Please contact Vita-Origin instead.', 503);
        }
        if (! $isAssistant && ! StudioChatbot::enabled()) {
            return $this->respond(StudioChatbot::UNAVAILABLE, 503);
        }

        $data = $request->validate(['message' => ['required', 'string', $isAssistant ? 'max:1000' : 'max:300'], 'page' => ['nullable', 'string', 'max:160']]);
        $key = 'storefront:chatbot:ip:' . hash('sha256', (string) $request->ip());

        $withinIpLimit = Cache::lock($key . ':lock', 30)->get(function () use ($key) {
            if (RateLimiter::tooManyAttempts($key, 10)) {
                return false;
            }

            RateLimiter::hit($key, 600);

            return true;
        });

        if (! $withinIpLimit) {
            return $this->respond('You’ve reached the message limit. Please try again in a few minutes or send a project inquiry.', 429);
        }

        $day = today()->toDateString();
        DB::table('chatbot_daily_usage')->insertOrIgnore(['day' => $day]);

        // The conditional update reserves one call even when PHP workers run concurrently.
        $reserved = DB::table('chatbot_daily_usage')
            ->where('day', $day)
            ->where('messages', '<', config('storefront_launch.chatbot.daily_cap'))
            ->increment('messages');

        if (! $reserved) {
            return $this->respond('The studio has reached today’s message limit. Send a project inquiry or check back tomorrow.', 429);
        }

        if ($isAssistant) {
            $session = $request->session()->getId();
            $threadKey = 'assistant:thread:' . $session;
            $result = Cache::lock($threadKey . ':lock', 40)->get(function () use ($assistant, $data, $session, $threadKey) {
                $history = Cache::get($threadKey, []);
                $answer = $assistant->reply($data['message'], $data['page'] ?? '', $history);
                if (! $answer) {
                    return $this->respond('I couldn’t reach the studio assistant. Try again shortly, or contact the team directly.', 503);
                }
                if ($answer['brief'] !== '') {
                    Cache::put('assistant:draft:' . $session . ':' . $answer['draft_id'], $answer['brief'], now()->addHours(2));
                }
                $turn = ['question' => $data['message'], 'message' => $answer['message'], 'action' => $answer['action']];
                $history[] = $turn;
                Cache::put($threadKey, array_slice($history, -10), now()->addHours(2));

                return response()->json($turn, 200, ['Cache-Control' => 'private, no-store']);
            });

            return $result ?: $this->respond('A reply is already on its way. Please try again in a moment.', 429);
        }

        $reply = $chatbot->reply($data['message']);

        return $reply === null ? $this->respond(StudioChatbot::UNAVAILABLE, 503) : $this->respond($reply);
    }

    private function respond(string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'start_url' => route('storefront.inquiry'),
        ], $status, ['Cache-Control' => 'no-store']);
    }
}
