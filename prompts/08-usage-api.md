# 08 — High-throughput usage API, idempotency and rate limiting

Implement POST /api/usage for authenticated customers to record metered usage.

Validate the customer's active subscription and tenant ownership, event type, positive quantity, and idempotency key. Enforce a database unique constraint so retries cannot create duplicate usage. Return a safe response for duplicate idempotency keys. Derive merchant/customer/subscription identifiers from authenticated data rather than trusting request values.

Add Laravel rate limiting for the usage endpoint. Consider high write volume, efficient indexes, minimal synchronous work, and queue-based aggregation. Provide complete code, routes, and Postman examples.
