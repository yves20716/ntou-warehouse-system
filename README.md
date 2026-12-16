# NEXUS WMS 公共倉儲管理系統

海大資料庫系統期末專題，以 PHP 與 MySQL 建置。客戶可建立貨物品項、申請入庫或出庫、查詢處理進度。倉儲員工確認收發後更新庫存，記錄每批貨物的儲區與進出數量。管理員維護員工資料、管理帳號並查閱異動紀錄。

| 用途 | 說明 |
| --- | --- |
| 本機安裝 | [網站、MySQL 與 phpMyAdmin](#本機排練) · [English setup guide](docs/LOCAL-SETUP.md) |
| 已評評分表 | [列印版 PDF](docs/demo/已評評分表.pdf) · [可編輯 Word 檔](docs/demo/已評評分表.docx) |
| 全系統英文講稿 | [上台講稿與畫面提示 PDF](docs/demo/Full-System-EN.pdf) · [可編輯文字版](docs/demo/Full-System-EN.md) |
| 正規化補充 | [3NF 與 BCNF 英文問答 PDF](docs/demo/Normalization-EN.pdf) · [文字版](docs/demo/Normalization-EN.md) |
| 客戶、倉儲與管理員操作 | [完整使用流程](docs/USAGE.md) |
| 網路部署 | [網路部署、建帳號與備份](docs/DEPLOYMENT.md) |
| 程式與資料庫測試 | [回歸測試](tests/README.md) |
| 課程 Demo | [Demo 講解 PDF](docs/demo/NEXUS-WMS-Demo.pdf)、[評分項目與程式對照](docs/PROJECT2-CHECKLIST.md) |

介面以電腦操作為主，上方導覽切換作業。倉儲首頁集中待辦收發與庫存查詢。批次頁依倉庫瀏覽，申請頁並排顯示清單與摘要，進出貨紀錄可按日期查閱。

## 本機排練

把這段話貼給能操作本機終端機的 AI，或直接照 [English setup guide](docs/LOCAL-SETUP.md) 執行。

> 請在我的電腦架設 https://github.com/yves20716/ntou-warehouse-system 。請依 main 分支的 docs/LOCAL-SETUP.md，用 Docker Compose 的 demo 模式啟動網站、MySQL 和 phpMyAdmin。保留既有專案與資料卷，只使用本機可用的連接埠。確認兩個登入頁都能開啟、warehouse 有 11 張表後，給我實際網址、示範帳密和下次啟停指令。測完保持服務開啟。

已下載最新版並啟動 Docker 的使用者，可在 `compose.yaml` 所在資料夾執行以下指令。

```sh
docker compose --profile demo up -d --build --wait
```

| 入口 | 示範帳號 | 預設示範密碼 |
| --- | --- | --- |
| [倉儲網站](http://127.0.0.1:8080/) | 客戶 `client`、`client2`，倉儲 `employee`，管理員 `hr` | `WarehouseDemo!26` |
| [phpMyAdmin](http://127.0.0.1:8081/) | `warehouse` | `warehouse-local-demo` |

排練時，用一般視窗登入客戶帳號，無痕視窗登入倉儲帳號。依[英文講稿](docs/demo/Full-System-EN.md)建立品項、入庫 10 箱、出庫 3 箱，再核對庫存餘量和兩筆進出貨紀錄。

登入 phpMyAdmin 後，選擇 `warehouse` 資料庫，開啟 `goods` 和 `inventory` 的「結構」頁，對照品項和批次的關係。若建庫時自訂了 `WAREHOUSE_DB_PASSWORD`，請用當時設定的密碼。

排練結束執行 `docker compose --profile demo stop`。下次在同一資料夾執行 `docker compose --profile demo up -d --wait`，即可沿用上次的資料。若連接埠已占用，可在 `.env` 分別設定 `WAREHOUSE_PORT` 和 `WAREHOUSE_PMA_PORT`。

![收發工作台：待辦、庫存查詢與直接收發](docs/images/desktop-workbench.jpg)

各台電腦的本機安裝使用獨立資料庫。多人共用庫存資料時，請部署 HTTPS 網站，並連線至同一個服務。

## 只啟動網站與 MySQL

先準備 Git、Docker 與 Docker Compose，確認 Docker 已啟動。macOS、Windows 可使用 Docker Desktop，Linux 可使用 Docker Engine 加 Compose。取得專案後執行：

```sh
git clone https://github.com/yves20716/ntou-warehouse-system.git
cd ntou-warehouse-system
docker compose up -d --build
docker compose ps
```

等 `docker compose ps` 顯示 `db` 為 healthy、`web` 已啟動後，在瀏覽器開啟 `http://localhost:8080`。首次啟動會在新的 MySQL 資料卷建立資料表並載入示範資料。

若 8080 已被占用，在專案根目錄的 `.env` 寫入 `WAREHOUSE_PORT=18080`，再執行相同指令，網址改成 `http://localhost:18080`。`.env` 不會提交到 Git。執行 `docker compose stop` 可關閉服務，`docker compose up -d` 可再次開啟，原資料會保留。

四組示範帳號的密碼都是 `WarehouseDemo!26`。資料庫裡的人名、公司與貨物僅供本機展示。

| 帳號 | 身分 | 可以操作的內容 |
| --- | --- | --- |
| `client` | 海岬選物 | 建立／編輯自己的貨物、提出或取消收發申請、查看庫存與紀錄 |
| `client2` | 山線器材 | 另一家客戶的相同功能，用來比較兩個客戶的可見範圍 |
| `employee` | 倉儲員工 | 管理貨物、處理客戶申請、登記實際收發 |
| `hr` | 帳號與人員管理員 | 管理一般帳號、啟停與重設需求，維護員工資料並查閱管理紀錄 |

## 進出貨操作範例

1. 用 `client` 登入「貨物品項」，按「建立品項」。貨名填「展示用收納盒-日期時間」，單位填「箱」，再從該列點「申請入庫」，數量填 10。
2. 改用 `employee` 登入，在「收發工作台」的待辦清單點「處理申請」，儲區選「基隆港倉／A-01」，按「確認入庫 10 箱」。也可到「客戶申請」搜尋貨名，點選左側申請，在右側摘要按「處理這筆申請」。
3. 改用 `client`，到「庫存批次」從左側選「基隆港倉」，搜尋本次貨名。點該批次的「申請出庫」，填 3，再由 `employee` 確認出庫，庫存剩 7 箱。
4. 開啟「進出貨紀錄」，搜尋本次貨名，再從左側選操作日期。應有 `+10` 與 `−3` 兩筆紀錄。點批次的貨名或「明細」也可查看收發歷程。
5. 客戶可取消尚未處理的申請；倉儲無法受理時可填原因，客戶從申請摘要開啟「查看完整明細」即可查看回覆。`client2` 查不到海岬選物的貨物。

出庫申請不會預扣或保留庫存；實際完成時會再次檢查餘量。每筆申請只能處理一次。倉儲員工仍可直接登記現場收發。新增、編輯、申請與批次明細以側邊面板開啟，關閉後保留原清單位置；若有未儲存的修改，會提示確認。

每個儲區由一位客戶承租。出庫數量必須小於或等於該批餘量。庫存更新與進出貨紀錄在同一筆 MySQL 交易中寫入；已有批次或入庫申請的貨物會保留，方便日後回查。儲區容量是參考資料，貨物依「箱」、「台」等各自的單位記錄。

## 帳號建立與啟用

管理員在「帳號管理」建立倉儲員工或客戶帳號，選取既有身分。新帳號先顯示「待啟用」，由主機管理者產生一次性連結交給本人：

```sh
docker compose exec -T web php bin/account.php invite warehouse-user --base-url http://localhost:8080
```

將 `warehouse-user` 換成建立的帳號，網址須對應該網站。連結有效 30 分鐘，使用一次即失效；重發會使舊連結失效。本人設定密碼後即可登入。正式網站改用 HTTPS 網域，完整指令見[部署說明](docs/DEPLOYMENT.md)。

管理員可啟停一般帳號及提出重設需求；密碼與連結不顯示在管理頁。網站不能建立管理員、調整既有帳號角色、改綁客戶或代登入。

## 已有 PHP 與 MySQL 的環境

使用 PHP 8.1 以上的 CLI、PDO MySQL 與 MySQL 8.0.16 以上。先建立空的 `warehouse` 資料庫，再以可建表的帳號依序匯入兩份 SQL。

```sh
mysql -u root -p warehouse < database/01-schema.sql
mysql -u root -p warehouse < database/02-seed.sql
```

另為網站建立可對該資料庫執行 SELECT、INSERT、UPDATE、DELETE 的專用帳號。將下列設定換成該帳號的連線資料，再從專案根目錄啟動網站。

```sh
export DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=warehouse
export DB_USER=warehouse DB_PASSWORD='你的本機資料庫密碼'
php -S 127.0.0.1:8080 -t public
```

## 檔案與資料表

| 位置 | 用途 |
| --- | --- |
| `public/index.php` | 登入 |
| `public/client.php` | 客戶貨物建檔、申請與查詢 |
| `public/employee.php` | 貨物、庫存與進出貨 |
| `public/admin.php` | 帳號、人員、權限一覽與管理紀錄 |
| `public/hr.php` | 舊版人資頁面入口，轉至管理頁面 |
| `public/actions.php` | 接收表單、檢查登入身分、執行對應操作 |
| `app/` | 資料庫連線、工作階段、查詢和更新邏輯 |
| `database/01-schema.sql` | 資料表、主外鍵及欄位限制 |
| `database/02-seed.sql` | 空資料庫第一次啟動用的示範資料 |

一座倉庫（`warehouses`）可分成多個儲區（`sections`）。客戶（`clients`）承租儲區並擁有貨物（`goods`）。每次入庫建立一個批次（`inventory`），每筆異動（`movements`）連回批次及承辦員工（`employees`）。登入帳號（`users`）連回對應的客戶或員工，以決定能查閱的資料與可執行的操作。

收發申請使用 `stock_requests`。入庫申請連到貨物；出庫申請連到指定批次。完成時連到實際產生的進出貨紀錄與承辦員工。取消及未受理申請也會保留。

帳號啟用與密碼重設使用 `account_tokens`，管理操作記錄於 `admin_audit`。目前共 11 張資料表、18 個外鍵。帳號停用或員工離職後，既有登入會失效，原收發紀錄仍可查詢。

## 更新已有的本機安裝

若先前以 `demo` 模式啟動 phpMyAdmin，先執行 `docker compose --profile demo stop phpmyadmin`。已有 11 張表的安裝須同步更新 PHP 和資料庫。先暫停 CLI 核發、停止網站並等候交易結束。依[一次性連結升級](docs/DEPLOYMENT.md#一次性連結升級)核對備份與舊資料，逐行執行，遇錯即停。舊版只有 8 或 9 張表時，請先看下方舊版說明。

```sh
docker compose stop web
umask 077
mkdir -p backups
backup=$(mktemp backups/before-token-upgrade.XXXXXXXX)
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces --set-gtid-purged=OFF "$MYSQL_DATABASE"' > "$backup"
printf '備份檔 %s\n' "$backup"
git pull --ff-only
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' < database/migrations/20261216-token-lifetime.sql
# 核對欄位與資料後再啟動網站。
docker compose up -d --build
docker compose ps
```

保留原專案目錄、`.env` 與資料卷，帳號、貨物和庫存會沿用既有資料。更新後重新整理網頁即可看到新介面。`git pull` 若提示本機有未提交修改，先保存或處理這些修改，再更新。

不要執行 `docker compose down -v`，也不要重新匯入 `02-seed.sql`，以免移除或覆寫既有資料。備份已由 Git 排除，應保存在私人位置。正式環境請依[部署文件的更新步驟](docs/DEPLOYMENT.md#更新既有安裝)操作。

### 2026-11-26 前的舊版資料庫

只有 8 張表的舊版須先新增收發申請表，再執行帳號管理 migration。以下指令適用於本機 Docker 示範版，從已更新的專案根目錄執行：

```sh
docker compose stop web
# 僅供尚無 stock_requests 的安裝：
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' < database/migrations/20261126-stock-requests.sql

# 尚未升級帳號管理的安裝：
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' < database/migrations/20261126-account-management.sql
docker compose up -d --build
```

本機示範版的資料庫帳號具備建表權限。若已自行縮減權限，請改用具建表及 CREATE ROUTINE 權限的管理帳號。自行安裝 MySQL 時可執行：

```sh
# 僅供尚無 stock_requests 的安裝：
mysql -u root -p warehouse < database/migrations/20261126-stock-requests.sql
mysql -u root -p warehouse < database/migrations/20261126-account-management.sql
```

升級會將 `hr` 角色改為 `admin`，保留原使用者名稱與密碼。既有員工的月薪留空，畫面顯示「未設定」；原時薪保留供核對，不自動換算。全新安裝直接使用完整 schema，示範員工則填入虛構月薪。

公開儲存庫提供程式、建表檔與虛構示範資料。帳密設定、一次性連結、備份、管理紀錄與含個資的報告應存放於私人位置。

## 啟動問題排查

- 網頁連不上：先執行 `docker compose ps` 確認 `db` 已 healthy、`web` 已啟動，再用 `docker compose logs --tail=50 web db` 查看錯誤。首次下載映像與初始化需要一些時間。
- 登入失敗：公開 seed 的密碼是 `WarehouseDemo!26`；已有資料卷會沿用舊資料，不會在更新程式時重設帳密。
- 升級後出現缺少資料表或欄位：依上方順序執行 migration，保留既有資料卷，勿重新匯入示範資料。
- 跨電腦連線：本機版只接受 loopback 連線。請依 [HTTPS 部署流程](docs/DEPLOYMENT.md) 設定主機與網域。

2026-12-10 新版已在 Ubuntu 24.04 amd64、arm64 的全新環境完成 Docker 測試。本機示範版與 HTTPS 部署版均通過建表、登入、收發、帳號管理及重啟後資料保留的檢查，詳見 [Docker 驗證紀錄](docs/DOCKER-VERIFICATION.md)。
