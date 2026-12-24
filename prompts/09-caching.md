# 09 — Plan and pricing caching

Add a service layer to cache active plan and pricing lookups using Laravel's Cache facade. Use a configurable TTL and invalidate the relevant cache entries after a merchant creates, updates, or deactivates a plan.

My local environment does not have Docker or Redis installed. Use Laravel's array cache driver for the local demonstration if acceptable, and clearly explain its limitations: it does not provide persistent shared cache across requests. Document how Redis would be configured in production. Provide complete files and exact .env changes.
