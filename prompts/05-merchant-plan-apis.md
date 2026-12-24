# 05 — Merchant plan CRUD APIs

Implement authenticated merchant APIs to list, create, view, update, and deactivate subscription plans.

Use Laravel Sanctum bearer-token authentication. A merchant must only access plans belonging to that merchant. Never accept merchant_id from the request body; derive the tenant from the authenticated merchant. Validate plan name, base price, billing cycle, included usage units, overage rate, and status.

Provide complete model changes, controllers, routes, validation, and Postman request examples. Include the merchant login request and explain how to use the returned token.
