# 06 — Customer authentication

Implement customer API login, profile, and logout using Laravel Sanctum.

A customer belongs to a merchant, so login must identify the merchant and scope the customer lookup to that merchant. Validate merchant email, customer email, and password. Ensure protected customer routes reject merchant tokens and reject users that are not Customer model instances.

Provide complete controller, model, route, and configuration changes, plus Postman examples.
