# ERD — Sistem Informasi Akuntansi MBR (Siklus Pengeluaran)

```mermaid
erDiagram
    EMPLOYEES {
        bigint employee_id PK
        varchar employee_code
        varchar employee_name
        varchar position_name
        boolean is_active
    }
    USERS {
        bigint user_id PK
        bigint employee_id FK
        bigint role_id FK
        varchar username
        varchar password_hash
        boolean is_active
    }
    ROLES {
        bigint role_id PK
        varchar role_name
    }
    CUSTOMERS {
        bigint customer_id PK
        varchar customer_code
        varchar customer_name
    }
    SUPPLIERS {
        bigint supplier_id PK
        varchar supplier_code
        varchar supplier_name
        boolean is_active
    }
    ITEMS {
        bigint item_id PK
        varchar item_code
        varchar item_name
        varchar item_type
        varchar unit
        decimal standard_cost
    }
    CHART_OF_ACCOUNTS {
        bigint account_id PK
        varchar account_code
        varchar account_name
        varchar account_type
    }
    BANK_ACCOUNTS {
        bigint bank_account_id PK
        bigint coa_account_id FK
        varchar bank_name
        varchar account_number
        decimal current_balance
    }
    PURCHASE_REQUISITIONS {
        bigint pr_id PK
        bigint requested_by FK
        bigint approved_by FK
        varchar pr_number
        date request_date
        varchar status
    }
    PURCHASE_REQUISITION_DETAILS {
        bigint pr_detail_id PK
        bigint pr_id FK
        bigint item_id FK
        decimal quantity
    }
    PURCHASE_ORDERS {
        bigint po_id PK
        bigint pr_id FK
        bigint supplier_id FK
        bigint created_by FK
        varchar po_number
        date order_date
        decimal total_amount
        varchar status
    }
    PURCHASE_ORDER_DETAILS {
        bigint po_detail_id PK
        bigint po_id FK
        bigint item_id FK
        decimal quantity
        decimal unit_price
        decimal received_quantity
    }
    GOODS_RECEIPTS {
        bigint receipt_id PK
        bigint po_id FK
        bigint received_by FK
        varchar receipt_number
        date receipt_date
        varchar status
    }
    GOODS_RECEIPT_DETAILS {
        bigint receipt_detail_id PK
        bigint receipt_id FK
        bigint po_detail_id FK
        decimal quantity_received
        decimal quantity_accepted
        decimal quantity_rejected
    }
    QUALITY_INSPECTIONS {
        bigint inspection_id PK
        bigint receipt_detail_id FK
        bigint inspected_by FK
        varchar result
        decimal accepted_quantity
        decimal rejected_quantity
    }
    SUPPLIER_INVOICES {
        bigint invoice_id PK
        bigint supplier_id FK
        bigint po_id FK
        bigint created_by FK
        varchar invoice_number
        date invoice_date
        date due_date
        decimal total_amount
        decimal outstanding_amount
        varchar status
    }
    INVOICE_DETAILS {
        bigint invoice_detail_id PK
        bigint invoice_id FK
        bigint po_detail_id FK
        decimal quantity
        decimal unit_price
    }
    THREE_WAY_MATCHINGS {
        bigint matching_id PK
        bigint invoice_id FK
        bigint po_id FK
        bigint receipt_id FK
        bigint matched_by FK
        varchar result
        decimal difference_amount
    }
    PAYABLE_PAYMENTS {
        bigint payment_id PK
        bigint invoice_id FK
        bigint bank_account_id FK
        bigint created_by FK
        varchar payment_number
        date payment_date
        decimal amount
        varchar status
    }
    PAYMENT_APPROVALS {
        bigint approval_id PK
        bigint payment_id FK
        bigint approver_id FK
        varchar decision
        datetime decision_at
    }

    ROLES ||--o{ USERS : assigns
    EMPLOYEES ||--o| USERS : owns
    EMPLOYEES ||--o{ PURCHASE_REQUISITIONS : requests
    EMPLOYEES ||--o{ PURCHASE_REQUISITIONS : approves
    PURCHASE_REQUISITIONS ||--|{ PURCHASE_REQUISITION_DETAILS : contains
    ITEMS ||--o{ PURCHASE_REQUISITION_DETAILS : requested
    PURCHASE_REQUISITIONS ||--o{ PURCHASE_ORDERS : basis
    SUPPLIERS ||--o{ PURCHASE_ORDERS : receives
    EMPLOYEES ||--o{ PURCHASE_ORDERS : creates
    PURCHASE_ORDERS ||--|{ PURCHASE_ORDER_DETAILS : contains
    ITEMS ||--o{ PURCHASE_ORDER_DETAILS : ordered
    PURCHASE_ORDERS ||--o{ GOODS_RECEIPTS : receives
    EMPLOYEES ||--o{ GOODS_RECEIPTS : records
    GOODS_RECEIPTS ||--|{ GOODS_RECEIPT_DETAILS : contains
    PURCHASE_ORDER_DETAILS ||--o{ GOODS_RECEIPT_DETAILS : received
    GOODS_RECEIPT_DETAILS ||--o{ QUALITY_INSPECTIONS : inspected
    EMPLOYEES ||--o{ QUALITY_INSPECTIONS : inspects
    SUPPLIERS ||--o{ SUPPLIER_INVOICES : issues
    PURCHASE_ORDERS ||--o{ SUPPLIER_INVOICES : billed
    SUPPLIER_INVOICES ||--|{ INVOICE_DETAILS : contains
    PURCHASE_ORDER_DETAILS ||--o{ INVOICE_DETAILS : referenced
    SUPPLIER_INVOICES ||--o{ THREE_WAY_MATCHINGS : matched
    GOODS_RECEIPTS ||--o{ THREE_WAY_MATCHINGS : compared
    EMPLOYEES ||--o{ THREE_WAY_MATCHINGS : checks
    SUPPLIER_INVOICES ||--o{ PAYABLE_PAYMENTS : paid
    BANK_ACCOUNTS ||--o{ PAYABLE_PAYMENTS : funds
    EMPLOYEES ||--o{ PAYABLE_PAYMENTS : creates
    PAYABLE_PAYMENTS ||--o{ PAYMENT_APPROVALS : requires
    EMPLOYEES ||--o{ PAYMENT_APPROVALS : approves
    CHART_OF_ACCOUNTS ||--o{ BANK_ACCOUNTS : maps
```
