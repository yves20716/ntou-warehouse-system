# NEXUS WMS | Shared Warehouse Management System

Group 10 · English presentation script · About 6 minutes with the live demo

> The screen cues follow the Chinese interface. Before the demo, use separate browser sessions for the client and warehouse staff. Create one unused product named `Draft-17`. [Rehearsal notes and source code](#rehearsal-notes-and-source-code)

## NEXUS WMS in action

### 01 · A shared warehouse

> Client / 我的倉儲 → 貨物品項

Hi everyone, we’re Group Ten. We built NEXUS to help several companies share a warehouse and keep track of their own goods.

Clients check their stock and request deliveries or pickups. Warehouse staff confirm what actually comes in and goes out. An administrator manages staff records and accounts.

Let’s follow ten boxes of coffee mugs through the warehouse.

### 02 · Register a product

> Client / 建立品項 → Mugs-17 · 箱 → 建立品項 → 編輯 → Blue Mugs-17 → 儲存變更

I’ll add coffee mugs to the catalog and count them by the box. This inserts a row into the goods table. Now I’ll rename the product Blue Mugs. The item number stays the same because we’re updating that same row.

### 03 · Request a delivery

> Client / 申請入庫 → 10 → 送出入庫申請 · 收發申請 → 待處理

I’ll ask the warehouse to receive ten boxes. Our PHP application inserts a row into the stock requests table in MySQL. The status is pending. The client can still cancel it. The balance stays at zero until the warehouse confirms delivery.

### 04 · Receive ten boxes

> Staff / 客戶申請 → 待處理 → Blue Mugs-17 → 處理這筆申請

Now I’m on the warehouse screen. The boxes have arrived. I’ll check the quantity on the right and select A-01, a section this client rents at the Keelung Port warehouse.

> 實際收貨儲區 → 基隆港倉／A-01 → 確認入庫 10 箱

When I confirm, the system creates a batch in inventory, adds a receipt to the movements table, and completes the request. MySQL handles all three changes in one transaction. If any step fails, it rolls them all back.

## Where did the ten boxes go?

### 05 · Request three boxes

> Client / 庫存批次 → 基隆港倉 → Blue Mugs-17 → 申請出庫 → 3 → 送出出庫申請

The client now sees ten boxes and a batch number. I’ll request three boxes from this batch. The request is pending, so the balance is still ten.

### 06 · Confirm the pickup

> Staff / 客戶申請 → 待處理 → Blue Mugs-17 → 處理這筆申請 → 確認出庫 3 箱

When I confirm the pickup, MySQL locks the request and the batch. The system checks that the request is still pending and that enough stock remains. If two people try to confirm the same pickup, only the first one can complete it.

The system updates the batch balance from ten to seven and adds a new row to the movements table.

### 07 · Trace both movements

> Staff / 進出貨紀錄 → Blue Mugs-17 → select today’s date · 全部

Here are the two entries. Ten came in and three went out. Each movement has its own ID, but both point to the same batch.

This query joins seven tables. From a movement we can trace the batch, the product, and its owner. We can also see the warehouse, the section, and the employee who handled it.

### 08 · Check the totals

> Client / 貨物品項 → Blue Mugs-17 · 在庫數量 7 箱 · 累計 1 批

The client now sees seven boxes and one batch. We group inventory rows by product, then use SUM for the quantity on hand and COUNT for the number of batches. The pickup changed the balance of an existing batch. That’s why we see two movements but only one batch.

## Who can change the records?

### 09 · Delete an unused item

> Staff / 貨物管理 → Draft-17 → 刪除 → 確認刪除

Here’s an unused item. I can delete it because it has no requests or batches. If we tried that with the mugs, MySQL would block the deletion. The batch and the original delivery request both refer to that product through foreign keys.

### 10 · Switch to another client

> Client / 登出 → client2 → 貨物品項 → search for Blue Mugs-17

Let’s search for Blue Mugs from another company’s account. It comes up empty. The server checks the login session and filters the results by the client’s company ID.

### 11 · Show the administrator’s permissions

> Admin / 登出 → hr → 權限一覽 → 帳號管理 → 管理紀錄

The administrator can edit staff records and disable client or warehouse accounts. The audit log shows who made each change. This role can’t ship goods or create another administrator.

If someone forgets their password, the server operator issues a one-time link. The user has thirty minutes to choose a new password.

### 12 · Connect the tables

> phpMyAdmin / warehouse → 結構 · goods → 結構 · inventory → 結構

Our database has eleven tables and eighteen foreign keys. Each table uses an ID as its primary key. One product can have many batches. We store the owner once in goods. Each batch uses the product ID to link back to that row.

> Staff / 進出貨紀錄 → Blue Mugs-17 · +10 / −3

We can now account for all ten boxes. The client picked up three. Seven are still in A-01. We know who handled both movements and when. Thank you.

## Rehearsal notes and source code

Open the client and staff accounts in separate browser sessions. Open phpMyAdmin in advance. As staff, use 貨物管理 → 新增貨物 to create Draft-17 for 海岬選物 with unit 箱. Leave it unused. Change 17 throughout for each new run.

### Source code

**Primary and foreign keys**

The stock_id column in movements refers to the primary key in inventory.

[`database/01-schema.sql#L3`](https://github.com/yves20716/ntou-warehouse-system/blob/main/database/01-schema.sql#L3) · [`database/01-schema.sql#L62`](https://github.com/yves20716/ntou-warehouse-system/blob/main/database/01-schema.sql#L62)

**Create, edit and delete**

Register and rename the product, submit a request and delete the unused item.

[`app/mutations.php#L4`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/mutations.php#L4) · [`app/requests.php#L4`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/requests.php#L4) · [`app/mutations.php#L43`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/mutations.php#L43)

**Requests, transactions and locks**

Lock the pending request and recheck the batch balance before shipping.

[`app/requests.php#L44`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/requests.php#L44) · [`app/mutations.php#L134`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/mutations.php#L134) · [`app/mutations.php#L150`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/mutations.php#L150)

**Queries and totals**

SUM and COUNT by goods_id. The movement history joins seven tables.

[`app/queries.php#L49`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/queries.php#L49) · [`app/queries.php#L54`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/queries.php#L54)

**Permissions and forms**

Check the session, role, CSRF token and one-time form token.

[`app/bootstrap.php#L75`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/bootstrap.php#L75) · [`public/actions.php#L12`](https://github.com/yves20716/ntou-warehouse-system/blob/main/public/actions.php#L12) · [`app/bootstrap.php#L125`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/bootstrap.php#L125)

**Administration**

We use EXISTS to flag staff with admin accounts and protect their records.

[`app/accounts.php#L40`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/accounts.php#L40) · [`app/accounts.php#L190`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/accounts.php#L190) · [`app/accounts.php#L4`](https://github.com/yves20716/ntou-warehouse-system/blob/main/app/accounts.php#L4)

### Questions after the demo

**How do you handle a form submitted twice?**

We check a CSRF token for the session and a separate one-time token for the form. Once we accept that form, we won’t accept a second submission with the same token.

**How did you check 3NF and BCNF?**

We checked the candidate keys and functional dependencies of each table. For BCNF, the left side of every nontrivial dependency must be a superkey. In goods, the ID is one key. The client ID and product name together form another. Each determines all the other columns. A table in BCNF also meets 3NF.

**What changed in the password reset table?**

The issue time determines when a link expires, but it can’t identify a token. Two links can be issued at the same time. We now store the issue time in account_tokens and add thirty minutes when we check the link.

[Local setup](https://github.com/yves20716/ntou-warehouse-system/blob/main/docs/LOCAL-SETUP.md) · [Grading checklist](https://github.com/yves20716/ntou-warehouse-system/blob/main/docs/PROJECT2-CHECKLIST.md) · [3NF and BCNF Q&A](https://github.com/yves20716/ntou-warehouse-system/blob/main/docs/demo/Normalization-EN.pdf)
