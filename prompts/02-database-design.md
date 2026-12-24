# 02 — Database design and migrations

Design a normalized, indexed MySQL schema for the multi-tenant subscription billing and usage-metering application.

Include merchants, customers, plans, subscriptions, subscription plan change history, raw usage events, daily usage aggregates, invoices, and invoice line items. Define columns, data types, foreign keys, unique constraints, and indexes. Enforce tenant boundaries and idempotency using a unique merchant/idempotency-key constraint.

Explain how the design supports 50 lakh or more usage events, why dashboards should read daily aggregates instead of repeatedly scanning raw events, and what production partitioning or denormalization options could be used. Provide complete Laravel migration files and exact commands. Preserve existing data; do not recommend destructive migration commands without warning.
