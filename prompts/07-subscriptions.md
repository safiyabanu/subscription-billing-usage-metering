# 07 — Plan discovery and customer subscriptions

Implement customer APIs to discover active plans belonging only to the customer's merchant, subscribe to a plan, view the current subscription, and change plans during a billing cycle.

Derive customer and merchant identity from the authenticated customer token. Accept only plan_id when subscribing; validate that the plan is active and belongs to the same merchant. Prevent multiple active subscriptions. Store a pricing snapshot on the subscription so later plan edits do not rewrite existing subscription pricing.

For plan changes, use a database transaction and lock the active subscription. Record old/new plan snapshots and calculate a time-based proration amount for the remaining cycle. Explain billing-cycle date handling and provide complete files and Postman examples.
