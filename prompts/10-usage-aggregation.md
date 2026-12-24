# 10 — Queued daily usage aggregation

Implement a queued Laravel job that processes unaggregated usage events in chunks and aggregates them by subscription, usage date, and event type.

Use database transactions, efficient chunking, and an aggregated_at marker to avoid processing the same raw events repeatedly. Use an appropriate unique key for daily aggregates. Add an Artisan command to dispatch the job and explain how to run a queue worker locally with the database queue driver.

Provide the migration changes, complete job, command, scheduler entry, exact terminal commands, and SQL checks to verify aggregation and idempotent reruns.
