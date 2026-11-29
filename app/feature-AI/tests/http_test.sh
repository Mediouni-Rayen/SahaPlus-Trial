#!/bin/sh
# HTTP test of the real endpoint index.php?page=assistant-ask (no MySQL, no API cost).
#   terminal 1: PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8099 tests/mock_openai_server.php
#   terminal 2: sh tests/http_test.sh
cd "$(dirname "$0")/.." || exit 1
export RAG_API_BASE_URL=http://127.0.0.1:8099/v1 RAG_API_KEY=test-key RAG_CHAT_MODEL=mock-chat RAG_EMBEDDING_MODEL=mock-embed RAG_SIMILARITY_THRESHOLD=0.45 RAG_TIMEOUT=3
php tests/http_prepare.php || exit 1
php -S 127.0.0.1:8098 tests/http_router.php >/tmp/http_app.log 2>&1 &
SERVER=$!
sleep 1
BASE=http://127.0.0.1:8098/index.php
JAR=$(mktemp)
fail=0
check() { if [ "$2" = "$3" ]; then echo "  PASS  $1"; else echo "  FAIL  $1  (got '$2', expected '$3')"; fail=1; fi; }
has()   { case "$2" in *"$3"*) echo "  PASS  $1";; *) echo "  FAIL  $1  (missing '$3' in: $2)"; fail=1;; esac; }
hasnt() { case "$2" in *"$3"*) echo "  FAIL  $1  (found '$3')"; fail=1;; *) echo "  PASS  $1";; esac; }
post() { curl -s -m 20 -b "$JAR" -c "$JAR" -H 'Content-Type: application/json' -H "X-CSRF-Token: $TOKEN" -w '\n%{http_code}' -d "$1" "$BASE?page=assistant-ask"; }

PAGE=$(curl -s -m 10 -b "$JAR" -c "$JAR" "$BASE?page=assistant")
TOKEN=$(echo "$PAGE" | sed -n 's/.*data-csrf="\([0-9a-f]*\)".*/\1/p' | head -1)
has "chat page renders and carries the CSRF token + ask endpoint" "$PAGE" 'page=assistant-ask'
check "CSRF token is 64 hex chars" "${#TOKEN}" "64"
hasnt "old data endpoint is no longer used by the page" "$PAGE" 'assistant-data'

echo "-- request validation"
R=$(curl -s -m 10 -w '\n%{http_code}' "$BASE?page=assistant-ask");                                   check "GET -> 405" "$(echo "$R" | tail -1)" 405
R=$(curl -s -m 10 -b "$JAR" -w '\n%{http_code}' -H 'Content-Type: application/json' -d '{"question":"hello"}' "$BASE?page=assistant-ask"); check "no CSRF header -> 403" "$(echo "$R" | tail -1)" 403
R=$(post 'not json');                                                                                  check "invalid JSON -> 400" "$(echo "$R" | tail -1)" 400
R=$(post '{"question":""}');                                                                           check "empty question -> 422" "$(echo "$R" | tail -1)" 422
R=$(post '{"question":123}');                                                                          check "non-string question -> 422" "$(echo "$R" | tail -1)" 422
LONG=$(php -r 'echo str_repeat("a", 1001);')
R=$(post "{\"question\":\"$LONG\"}");                                                                  check "1001 characters -> 422" "$(echo "$R" | tail -1)" 422

echo "-- answers"
R=$(post '{"question":"How can I stay hydrated? I rarely drink water","new_conversation":true}'); BODY=$(echo "$R" | head -1)
check "RAG question -> 200" "$(echo "$R" | tail -1)" 200
has "JSON has answer, tier and sources with url" "$BODY" '"tier":"informational"'
has "source link returned" "$BODY" '"url":"https://www.who.int/"'
has "metadata returned" "$BODY" '"topics":["Hydration"]'
hasnt "no embedding / knowledge dump in the response" "$BODY" 'embedding'
R=$(post '{"question":"I have chest pain"}'); BODY=$(echo "$R" | head -1)
has "urgent reply" "$BODY" '"tier":"urgent"'
has "urgent reply did not use the LLM" "$BODY" '"llm":false'
has "emergency number returned" "$BODY" '"emergencyNumber":"190"'
R=$(post '{"question":"What is the weather in Paris today for football?"}'); has "unrelated question -> outside" "$(echo "$R" | head -1)" '"kind":"outside"'

echo "-- logs (ai_conversation / ai_message)"
php -r '$p=new PDO("sqlite:.test-http.sqlite"); foreach($p->query("SELECT c.id,c.tier,c.status,count(m.id) n FROM ai_conversation c JOIN ai_message m ON m.conversation_id=c.id GROUP BY c.id") as $r) echo json_encode($r),"\n";' > /tmp/http_logs.txt
cat /tmp/http_logs.txt
has "one conversation, tier escalated to urgent" "$(cat /tmp/http_logs.txt)" '"tier":"urgent"'
has "conversation holds the 3 exchanges (6 messages)" "$(cat /tmp/http_logs.txt)" '"n":6'

echo "-- provider failures are reported safely"
php -r '$p=new PDO("sqlite:.test-http.sqlite"); $p->exec("UPDATE ai_setting SET emergency_number=190");' 
R=$(post '{"question":"How can I stay hydrated? TRIGGER_500"}'); BODY=$(echo "$R" | head -1)
check "provider error -> 502" "$(echo "$R" | tail -1)" 502
has "safe JSON error" "$BODY" '"ok":false'
hasnt "no key / host / stack trace in error" "$BODY" '127.0.0.1'
hasnt "no key in error" "$BODY" 'test-key'
hasnt "no stack trace" "$BODY" 'Stack trace'
R=$(post '{"question":"How can I stay hydrated? TRIGGER_SLOW"}'); check "provider timeout -> 504" "$(echo "$R" | tail -1)" 504

echo "-- rate limit (20 per minute per session)"
LAST=200
for i in $(seq 1 25); do R=$(post '{"question":"hello"}'); LAST=$(echo "$R" | tail -1); [ "$LAST" = 429 ] && break; done
check "429 after the limit" "$LAST" 429

kill $SERVER 2>/dev/null; rm -f "$JAR" .test-http.sqlite
[ $fail = 0 ] && echo "HTTP TESTS PASSED" || echo "HTTP TESTS FAILED"
exit $fail
