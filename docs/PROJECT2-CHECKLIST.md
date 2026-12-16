# Project 2 展示與檢查

[全系統英文講稿](demo/Full-System-EN.pdf) 按上台操作順序列出講稿與畫面提示。啟動步驟見 [Demo 講解 PDF](demo/NEXUS-WMS-Demo.pdf)。下表可依評分項目查找畫面與程式碼。

## 基本功能

| 評分項目 | 系統實作 | 展示位置與程式 |
| --- | --- | --- |
| 至少 4 張表 | 11 張資料表 | [完整 DDL](../database/01-schema.sql) |
| 至少 3 個主鍵 | 11 張表均有主鍵 | 各表的 `id` |
| 外鍵關係 | 18 個外鍵 | 貨物、客戶、儲區、批次、員工、申請與帳號的關聯 |
| 至少 3 張表新增資料 | 建立品項寫入 `goods`；入庫寫入 `inventory`、`movements`；另有員工、申請與帳號新增 | 客戶「貨物品項」、倉儲「登記入庫」；[mutations.php](../app/mutations.php) |
| 修改 | 品項名稱、員工資料；出庫更新批次餘量 | 倉儲「貨物管理」、管理員「人員名冊」；[mutations.php](../app/mutations.php) |
| 刪除 | 刪除無關聯的貨物或員工；已有歷史關聯者拒絕刪除 | 倉儲「貨物管理」、管理員「人員名冊」；[mutations.php](../app/mutations.php) |
| 多表 JOIN | 批次查詢連接貨物、客戶、儲區與倉庫；收發紀錄再連接承辦員工 | 倉儲「庫存與收發」「進出貨紀錄」；[queries.php](../app/queries.php) |
| SQL 聚合函數 | `SUM(quantity)` 加總品項餘量，`COUNT(*)` 計算累計批次 | 客戶「貨物品項」的「在庫數量」與「累計批次」；[queries.php](../app/queries.php)、[client.php](../public/client.php) |

聚合查詢先依 `goods_id` 彙總庫存，再用 `LEFT JOIN` 接回貨物。未入庫品項仍顯示 0；已出清批次列入累計批次數。客戶查詢保留公司範圍限制，同名品項不會合併計算。

## 進階功能展示

| 功能 | 操作與檢查 | 程式 |
| --- | --- | --- |
| Session 與角色權限 | 分別登入客戶、倉儲、管理員；跨角色頁面及寫入請求被拒絕 | [bootstrap.php](../app/bootstrap.php)、[actions.php](../public/actions.php) |
| 關聯子查詢 | 人員名冊以 `EXISTS` 判斷員工是否擁有管理員帳號，限制修改 | [accounts.php](../app/accounts.php) 的 `admin_data()` |
| 收發交易 | 庫存、進出貨紀錄與申請狀態一併提交；寫入失敗時回復 | [mutations.php](../app/mutations.php)、[requests.php](../app/requests.php) |
| 同時操作與重送保護 | 鎖定批次和待處理申請；兩次出庫不可超過餘量，同一申請只能完成一次 | `FOR UPDATE` 與 [requests_db.php](../tests/requests_db.php) |
| 一次性帳號啟用 | 管理員建帳號，主機發行連結，本人設定密碼；過期、重發及重複使用皆受限制 | [accounts.php](../app/accounts.php)、[account.php](../bin/account.php) |
| 管理紀錄 | 建帳號、啟停、重設及人員修改留下操作者、時間和對象 | 管理員「管理紀錄」；[accounts.php](../app/accounts.php) |
| 桌面作業介面 | 待辦工作台、倉庫導覽、日期流水帳、申請清單與摘要同步；搜尋、狀態篩選、分頁、側邊面板及未儲存提醒 | [layout.php](../public/partials/layout.php)、[workflows.php](../public/partials/workflows.php)、[public/assets](../public/assets) |
| 安裝與部署 | 空資料卷建表、本機示範版、HTTPS 部署、備份還原與舊版升級 | [部署流程](DEPLOYMENT.md)、[Docker 驗證](DOCKER-VERIFICATION.md) |

展示時開啟對應畫面與程式碼。進階功能是否分開計分及實際分數，由助教依評分表判定。

## 展示操作順序

| 順序 | 畫面操作 | 對應評分項目 |
| --- | --- | --- |
| 1 | 開啟 `database/01-schema.sql`，指出 `goods`、`inventory`、`movements` 的主鍵與外鍵。 | 資料表數、主鍵、外鍵 |
| 2 | `client` 在「貨物品項」建立品項，再編輯貨名，提出入庫 10 箱。 | 新增、修改 |
| 3 | `employee` 在「收發工作台」受理申請；選 A-01，確認入庫。 | 新增多表、交易與關聯 |
| 4 | 在「庫存與收發」左側選倉庫，搜尋貨名並開啟批次明細。 | 多表 JOIN |
| 5 | `client` 對同一批次申請出庫 3 箱，`employee` 在「客戶申請」選取該列，核對右側摘要後完成出庫。 | 修改、餘量檢查、申請狀態 |
| 6 | 「進出貨紀錄」搜尋貨名、選作業日期；客戶「貨物品項」應顯示餘量 7、累計 1 批。 | JOIN、SUM、COUNT |
| 7 | 倉儲另建沒有申請或批次的臨時貨物，再刪除；嘗試刪除已有收發紀錄的品項會被拒絕。 | 刪除、關聯保護 |
| 8 | `client2` 搜尋同一貨名；`hr` 查看帳號待辦、帳號管理與管理紀錄。 | 資料隔離、角色權限、帳號管理 |

每次展示使用不同貨名，並記下本次申請編號與批號。助教查看程式時，從上表對應的頁面回到「基本功能」或「進階功能展示」的程式連結即可。

## 2026-12-03 本機驗證

- SQL 聚合：多批次、零庫存、未入庫、跨客戶同名品項及字面搜尋均通過。
- 主管選單：新增時不列離職員工；既有離職主管保留原值並提示重新指定，避免默默清空關聯。
- 收發流程：入庫 10、出庫 3，餘量為 7；重送、超額出庫、客戶隔離、取消及未受理檢查通過。
- 資料庫測試已更新登入狀態；中途重新導向或提前結束會回傳失敗。
- 角色、CSRF、欄位驗證、並行收發、帳號啟停與一次性連結檢查通過。

Docker 本機示範版與 HTTPS 部署版也已在 amd64、arm64 通過驗證：[執行紀錄](https://github.com/yves20716/ntou-warehouse-system/actions/runs/47038915710)。

完整測試指令見 [tests/README.md](../tests/README.md)。正式報告與個人分工表另行保存在本機，不納入公開儲存庫。
