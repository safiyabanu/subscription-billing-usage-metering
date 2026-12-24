# 12 — Merchant dashboard analytics

Implement GET /api/merchants/{id}/dashboard and a simple merchant dashboard UI.

The API must scope all data to the authenticated merchant and provide the top five customers by usage this month, projected overage revenue for the current billing cycle, and customers whose usage dropped by more than 50% compared with the previous month.

Use daily usage aggregates rather than scanning raw usage events. Include current-cycle usage and included allowance totals across active subscriptions. The UI should allow a merchant to select a plan when the merchant has multiple plans. For the top five customers, show only customer name, plan name, and usage; do not add an unnecessary chart for that section.

Provide complete controller, routes, Blade/JavaScript changes, and explain the calculations.
