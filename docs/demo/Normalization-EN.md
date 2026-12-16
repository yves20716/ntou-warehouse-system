# NEXUS WMS | Checking 3NF and BCNF

Group 10 · Two speakers · About 2 minutes

## Speaker 1 | Who owns the goods?

*phpMyAdmin · Structure · goods  /  inventory · Report 2, p. 29*

For each of our eleven tables, we used the business rules and SQL constraints to identify candidate keys and check functional dependencies.

Take the goods table. Two clients can both register an item called “Storage Box.” One might count it by the piece and the other by the carton. So the name alone can’t tell us the unit.

Each client can use an item name only once. So the client ID and item name together form a candidate key. The item ID alone is another candidate key.

The same item can arrive in several batches. We record the owner once in the goods table. To find out who owns a batch, we join inventory with goods using the item ID.

## Speaker 2 | Why we changed the token table

*phpMyAdmin · Structure · account_tokens · Report 2, pp. 17, 27, 31*

We found a problem in our original token table. Every password reset link had a fixed lifetime of thirty minutes. If we issued a link at nine, we knew it would expire at nine thirty.

The issue time determined the expiration time. But two tokens can be issued in the same second, so the issue time wasn’t a superkey. That violated BCNF.

We removed the expiration column. Now the system calculates the deadline when the user submits a new password.

We applied the same test across all eleven tables. Under our business rules, the left side of every nontrivial functional dependency now identifies an entire row. That makes it a superkey. So all eleven tables satisfy BCNF, and therefore 3NF.

# Questions from the instructor

**How did you check all eleven tables?**

We checked which dependencies the rules guarantee. For each nontrivial dependency, we asked whether the columns on the left uniquely identify a row. A few sample rows alone can’t establish that.

**How is BCNF stricter than 3NF?**

Suppose X determines a column A outside X. BCNF requires X to be a superkey. If X isn’t a superkey, 3NF still allows the dependency when A belongs to a candidate key.

**What makes a superkey a candidate key?**

A candidate key is a minimal superkey. In goods, the client ID and item name work together. If we remove either one, we can no longer guarantee a unique match.

**Does a primary key guarantee BCNF?**

No. The original token table had a primary key, yet the issue time determined the expiration time. That also broke 3NF because the issue time wasn’t a superkey and the expiration time wasn’t part of any candidate key.

**Why would storing the client ID in inventory be a problem?**

The item ID determines the client ID, but one item can have many batches. If we stored both IDs in inventory, the item ID would determine the owner without identifying a batch.

**Why isn’t movement_id a candidate key for every request?**

Only completed requests have a movement ID. Several pending requests can have NULL in that column, so we use the request ID to identify a row across the whole table.

## Candidate keys in all eleven tables

Every table has an id primary key. The second column lists any other candidate key.

| Table | Other candidate key |
| --- | --- |
| clients, warehouses | name |
| sections | (warehouse_id, name) |
| goods | (client_id, name) |
| users | username |
| account_tokens | token_hash |
| employees, inventory, movements, stock_requests, admin_audit | None |
