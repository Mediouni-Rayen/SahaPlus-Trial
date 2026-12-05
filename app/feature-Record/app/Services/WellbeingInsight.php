<?php
declare(strict_types=1);

/**
 * Intelligent SafeSpace Wellbeing & Clinical Co-Pilot Engine.
 *
 * Provides:
 *  1. Single-session Wellbeing Score (0..100), emotional stability, risk tier, and instant supportive guidance.
 *  2. Cross-session Mood Trend & Deterioration Detector across recent recordings + post-session check-ins.
 *  3. Back Office Therapist Co-Pilot: context-aware AI Reply Draft + Suggested Follow-Up Action Plan.
 *
 * Non-diagnostic educational support only; never replaces clinical judgment.
 */
final class WellbeingInsight
{
    private const POSITIVE_WEIGHTS = ['happy' => 1.0, 'surprised' => 0.35, 'neutral' => 0.45];
    private const NEGATIVE_WEIGHTS = ['sad' => 1.0, 'fearful' => 1.05, 'angry' => 0.9, 'disgusted' => 0.75];

    /**
     * Analyse one recording (with optional attached check-ins and follow-ups).
     *
     * @param list<SessionCheckin> $checkins
     * @param list<SessionFollowUp> $followups
     * @return array{
     *   wellbeing_score: int|null,
     *   risk_level: string,
     *   risk_label: string,
     *   stability_label: string,
     *   shifts: int,
     *   reasons: list<string>,
     *   copilot_headline: string,
     *   copilot_message: string,
     *   copilot_exercise: string,
     *   show_emergency: bool
     * }
     */
    public static function analyzeSession(Recording $recording, array $checkins = [], array $followups = []): array
    {
        $expr = $recording->getExpressions();
        $hasMood = $recording->hasMood() && $expr !== [];
        $score = null;
        $reasons = [];

        if ($hasMood) {
            $pos = 0.0;
            foreach (self::POSITIVE_WEIGHTS as $k => $w) {
                $pos += (float)($expr[$k] ?? 0.0) * $w;
            }
            $neg = 0.0;
            foreach (self::NEGATIVE_WEIGHTS as $k => $w) {
                $neg += (float)($expr[$k] ?? 0.0) * $w;
            }
            // Baseline 62 shifted by positive vs negative facial expression balance
            $raw = 62.0 + ($pos * 40.0) - ($neg * 58.0);
            $score = max(5, min(98, (int)round($raw)));

            foreach ($recording->getIndicators() as $ind) {
                if ($ind['level'] === 'high') {
                    $reasons[] = $ind['title'];
                }
            }
        }

        // Blend post-session check-ins into risk evaluation
        $urgentCheckins = 0;
        $latestCheckinMood = null;
        foreach ($checkins as $ci) {
            if ($latestCheckinMood === null) {
                $latestCheckinMood = $ci->getMoodScore();
            }
            if ($ci->getMoodScore() <= 2 || $ci->getTherapistFlag() === 'urgent') {
                $urgentCheckins++;
            }
        }
        if ($latestCheckinMood !== null) {
            $checkinScaled = $latestCheckinMood * 20;
            $score = $score !== null ? (int)round($score * 0.65 + $checkinScaled * 0.35) : $checkinScaled;
            if ($latestCheckinMood <= 2) {
                $reasons[] = "Low post-session self-check-in ({$latestCheckinMood}/5)";
            }
        }

        // Emotional timeline volatility
        $timeline = array_values(array_filter($recording->getTimeline(), static fn ($m): bool => $m !== null));
        $shifts = 0;
        for ($i = 1, $n = count($timeline); $i < $n; $i++) {
            if ($timeline[$i] !== $timeline[$i - 1]) {
                $shifts++;
            }
        }
        $stability = match (true) {
            count($timeline) < 2 => 'Not enough slices',
            $shifts === 0 => 'Steady',
            $shifts <= 2 => 'Mild variation',
            default => 'Dynamic / shifting',
        };

        $overdueCount = 0;
        foreach ($followups as $fu) {
            if ($fu->isOverdue()) {
                $overdueCount++;
            }
        }
        if ($overdueCount > 0) {
            $reasons[] = "$overdueCount overdue care-plan action(s)";
        }

        $riskLevel = 'low';
        if ($recording->needsAttention() || $urgentCheckins > 0 || ($score !== null && $score < 42)) {
            $riskLevel = 'high';
        } elseif ($score !== null && $score < 62 || $overdueCount > 0) {
            $riskLevel = 'moderate';
        }

        $riskLabel = match ($riskLevel) {
            'high' => 'High priority',
            'moderate' => 'Moderate watch',
            default => 'Steady / low',
        };

        [$headline, $message, $exercise] = self::buildSupportiveGuidance($recording, $riskLevel, $score);

        return [
            'wellbeing_score' => $score,
            'risk_level' => $riskLevel,
            'risk_label' => $riskLabel,
            'stability_label' => $stability,
            'shifts' => $shifts,
            'reasons' => array_values(array_unique($reasons)),
            'copilot_headline' => $headline,
            'copilot_message' => $message,
            'copilot_exercise' => $exercise,
            'show_emergency' => $riskLevel === 'high',
        ];
    }

    /**
     * Cross-session trend detection across a patient's recent recordings and check-ins (newest first).
     *
     * @param list<Recording> $recordings
     * @param list<SessionCheckin> $checkins
     * @return array{
     *   direction: string,
     *   label: string,
     *   headline: string,
     *   details: string,
     *   average_score: int|null,
     *   attention_streak: int,
     *   top_triggers: list<string>,
     *   should_alert: bool
     * }
     */
    public static function analyzePatientTrend(array $recordings, array $checkins = []): array
    {
        $recent = array_slice($recordings, 0, 5);
        $scores = [];
        $attentionStreak = 0;
        $countingStreak = true;

        foreach ($recent as $r) {
            $insight = self::analyzeSession($r);
            if ($insight['wellbeing_score'] !== null) {
                $scores[] = $insight['wellbeing_score'];
            }
            if ($countingStreak && ($r->needsAttention() || $insight['risk_level'] === 'high')) {
                $attentionStreak++;
            } else {
                $countingStreak = false;
            }
        }

        $lowCheckinStreak = 0;
        foreach (array_slice($checkins, 0, 3) as $ci) {
            if ($ci->getMoodScore() <= 2) {
                $lowCheckinStreak++;
            } else {
                break;
            }
        }

        $triggerCounts = [];
        foreach ($checkins as $ci) {
            $raw = trim((string)($ci->getTriggers() ?? ''));
            if ($raw === '') {
                continue;
            }
            foreach (preg_split('/[,;]+/', $raw) ?: [] as $part) {
                $tag = mb_strtolower(trim($part));
                if ($tag !== '') {
                    $triggerCounts[$tag] = ($triggerCounts[$tag] ?? 0) + 1;
                }
            }
        }
        arsort($triggerCounts);
        $topTriggers = array_slice(array_keys($triggerCounts), 0, 3);

        $avg = $scores !== [] ? (int)round(array_sum($scores) / count($scores)) : null;

        // Scores are newest-first: declining if newest < oldest by >= 12 points or 3 consecutive drops
        $droppingThree = count($scores) >= 3 && $scores[0] < $scores[1] && $scores[1] < $scores[2];
        $significantDrop = count($scores) >= 2 && ($scores[count($scores) - 1] - $scores[0]) >= 12;
        $significantGain = count($scores) >= 2 && ($scores[0] - $scores[count($scores) - 1]) >= 10;

        if ($attentionStreak >= 2 || $lowCheckinStreak >= 2) {
            return [
                'direction' => 'alert',
                'label' => 'Sustained distress trend',
                'headline' => 'Consecutive elevated-distress sessions detected',
                'details' => $attentionStreak >= 2
                    ? "The last $attentionStreak consecutive sessions showed elevated wellbeing indicators. Priority therapist follow-up is recommended."
                    : "The last $lowCheckinStreak mood check-ins reported low scores (≤ 2/5). Proactive check-in recommended.",
                'average_score' => $avg,
                'attention_streak' => max($attentionStreak, $lowCheckinStreak),
                'top_triggers' => $topTriggers,
                'should_alert' => true,
            ];
        }

        if ($droppingThree || $significantDrop) {
            return [
                'direction' => 'declining',
                'label' => 'Declining mood trend',
                'headline' => 'Wellbeing scores have been trending downward',
                'details' => 'Recent check-in signals show a downward shift compared to earlier sessions. Consider scheduling a gentle follow-up.',
                'average_score' => $avg,
                'attention_streak' => $attentionStreak,
                'top_triggers' => $topTriggers,
                'should_alert' => ($avg !== null && $avg < 50),
            ];
        }

        if ($significantGain) {
            return [
                'direction' => 'improving',
                'label' => 'Improving trend',
                'headline' => 'Positive upward momentum across recent sessions',
                'details' => 'Recent sessions show stronger positive emotional balance than earlier recordings.',
                'average_score' => $avg,
                'attention_streak' => 0,
                'top_triggers' => $topTriggers,
                'should_alert' => false,
            ];
        }

        return [
            'direction' => 'stable',
            'label' => 'Stable baseline',
            'headline' => $recordings === [] ? 'No baseline yet' : 'Mood signals are broadly steady',
            'details' => $recordings === []
                ? 'Record your first session to unlock personalized mood trend insights.'
                : 'No sudden negative shifts detected across recent SafeSpace check-ins.',
            'average_score' => $avg,
            'attention_streak' => $attentionStreak,
            'top_triggers' => $topTriggers,
            'should_alert' => false,
        ];
    }

    /**
     * Back Office Therapist Co-Pilot: prepares an editable reply draft and a suggested follow-up action.
     *
     * @param list<SessionCheckin> $checkins
     * @param list<SessionFollowUp> $followups
     * @param array<string, mixed>|null $trend
     * @return array{
     *   reply_draft: string,
     *   followup_title: string,
     *   followup_category: string,
     *   followup_priority: string,
     *   followup_due_date: string,
     *   followup_instructions: string
     * }
     */
    public static function buildTherapistDraft(Recording $recording, array $checkins = [], array $followups = [], ?array $trend = null): array
    {
        $firstName = trim(explode(' ', $recording->getPatientName())[0] ?? '');
        $greeting = $firstName !== '' ? "Hello $firstName," : 'Hello,';
        $mood = $recording->getDominantMood();
        $sessionInsight = self::analyzeSession($recording, $checkins, $followups);

        $topicLine = $recording->getPrompt() !== null
            ? 'Thank you for opening up about "' . $recording->getPrompt() . '".'
            : 'Thank you for taking the time to record and share this SafeSpace check-in.';

        $moodLine = match ($mood) {
            'sad' => 'I noticed signs of heaviness and low mood during your session, and I want you to know you do not have to carry that alone.',
            'fearful', 'surprised' => 'Your expression patterns showed moments of tension and worry. Pausing to express what feels overwhelming is an important step.',
            'angry', 'disgusted' => 'I saw signs of frustration and emotional strain in this check-in. Those feelings are valid signals that something needs care and space.',
            'happy' => 'It is encouraging to see moments of warmth and positive energy in your check-in. Let us keep building on what is supporting you.',
            'neutral' => 'Your tone came across calm and steady, though sometimes a quiet expression can still hide mental fatigue.',
            default => 'I reviewed your voice/session carefully to make sure we stay connected between check-ins.',
        };

        $trendLine = '';
        if ($trend !== null && ($trend['direction'] ?? '') === 'alert') {
            $trendLine = "\n\nBecause your recent check-ins show recurring distress, I would like us to prioritize a live check-in soon.";
        } elseif ($trend !== null && !empty($trend['top_triggers'])) {
            $trendLine = "\n\nI also noticed recurring triggers around: " . implode(', ', $trend['top_triggers']) . '.';
        }

        // Tailored follow-up suggestion
        [$fuTitle, $fuCategory, $fuPriority, $days, $fuInstructions] = match ($mood) {
            'sad' => [
                'Gentle 10-minute mood & sunlight walk',
                'social',
                $sessionInsight['risk_level'] === 'high' ? 'high' : 'medium',
                '+2 days',
                'Step outside for 10 minutes or message one trusted person today, then log a short post-session check-in.',
            ],
            'fearful', 'surprised' => [
                '4-7-8 grounding breath before sleep',
                'breathing',
                $sessionInsight['risk_level'] === 'high' ? 'high' : 'medium',
                '+2 days',
                'Practice 4 cycles of 4-7-8 breathing whenever tension rises, and note what helped settle your mind.',
            ],
            'angry', 'disgusted' => [
                'Trigger pause & boundary journal',
                'journaling',
                $sessionInsight['risk_level'] === 'high' ? 'high' : 'medium',
                '+3 days',
                'Write down the main trigger from today and one small boundary or break you can take tomorrow.',
            ],
            'happy' => [
                'Capture 3 moments that worked this week',
                'journaling',
                'low',
                '+5 days',
                'Record three habits, people, or routines that supported your positive mood so you can repeat them.',
            ],
            default => [
                'Evening sleep & energy wind-down check',
                'sleep',
                $sessionInsight['risk_level'] === 'high' ? 'high' : 'medium',
                '+3 days',
                'Avoid screens 30 minutes before bed and log how rested you feel in your next SafeSpace check-in.',
            ],
        };

        if ($sessionInsight['risk_level'] === 'high') {
            $fuPriority = 'high';
            if ($mood === 'sad' || $mood === 'fearful') {
                $fuCategory = 'consultation';
                $fuTitle = 'Priority therapist follow-up & safety check';
            }
        }

        $safetyClose = $sessionInsight['risk_level'] === 'high'
            ? "\n\nIf distress becomes overwhelming before we speak, please reach out to a trusted person nearby or call 190 (SAMU) in Tunisia."
            : "\n\nPlease complete the follow-up step attached to your care plan and let me know how you feel afterward.";

        $replyDraft = "$greeting\n\n$topicLine $moodLine$trendLine\n\nSuggested step: $fuTitle — $fuInstructions$safetyClose\n\nTake gentle care,\nYour SafeSpace Care Team";

        return [
            'reply_draft' => $replyDraft,
            'followup_title' => $fuTitle,
            'followup_category' => $fuCategory,
            'followup_priority' => $fuPriority,
            'followup_due_date' => date('Y-m-d', strtotime($days)),
            'followup_instructions' => $fuInstructions,
        ];
    }

    /** @return array{0: string, 1: string, 2: string} */
    private static function buildSupportiveGuidance(Recording $recording, string $riskLevel, ?int $score): array
    {
        $mood = $recording->getDominantMood();
        if ($riskLevel === 'high') {
            return [
                'Elevated emotional strain detected — gentle support recommended',
                'Your session signals show noticeable heaviness or stress' . ($score !== null ? " (Wellbeing index: $score/100)" : '') . '. Your therapist / care team is notified for priority review.',
                'Try the 12-second calm breathing pause right now, drink a glass of water, and consider speaking with someone you trust today.',
            ];
        }

        return match ($mood) {
            'happy' => [
                'Positive emotional balance detected',
                'Your expressions reflected warmth and positive engagement' . ($score !== null ? " (Wellbeing index: $score/100)" : '') . '.',
                'Take 60 seconds to note what contributed to feeling good today so you can revisit it on tougher days.',
            ],
            'sad' => [
                'Gentle self-care suggested for low mood',
                'Your session showed frequent sad expressions' . ($score !== null ? " (Wellbeing index: $score/100)" : '') . '. Sharing it here is a healthy step.',
                'Try one small grounding action: step into fresh air for 5 minutes or write a short follow-up check-in.',
            ],
            'fearful', 'surprised' => [
                'Signs of tension or worry noticed',
                'Frequent anxious or startled expressions appeared during your check-in' . ($score !== null ? " (Wellbeing index: $score/100)" : '') . '.',
                'Name 5 things you can see and 4 things you can touch to help your nervous system settle.',
            ],
            'angry', 'disgusted' => [
                'Signs of frustration or tension noticed',
                'Your expressions showed elevated frustration' . ($score !== null ? " (Wellbeing index: $score/100)" : '') . '.',
                'Give yourself permission to step back for 5 minutes and release tension with slow exhales.',
            ],
            'neutral' => [
                'Calm, steady baseline recorded',
                'Your facial expression remained mostly calm and steady' . ($score !== null ? " (Wellbeing index: $score/100)" : '') . '.',
                'Check in with your energy level below — even a calm face can carry hidden tiredness.',
            ],
            default => [
                'Voice / privacy-first session saved',
                'Not enough facial frames were captured for visual scoring (normal in voice-only mode). Your recording is safely stored for therapist review.',
                'Add a quick 1–5 mood check-in so your therapist also sees how you feel in your own words.',
            ],
        };
    }
}
