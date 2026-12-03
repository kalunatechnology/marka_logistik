# Peta Arsitektur Database 5 Zona (`bsp_tracking_web`)

Dokumen ini memetakan seluruh tabel database ke dalam **5 Zona Tegas** dengan isolasi multi-tenant (`company_id` + trait `BelongsToCompany`) dan pemisahan antara 3 kategori aplikasi inti (`APP_3PL_UNIVERSAL`, `APP_WAREHOUSE_DIST`, `APP_COLD_CHAIN_FOOD`) serta **Zona Integrasi BSP**.

---

## Pembagian 5 Zona Database

### Zona 1 — Core Tenant & Governance
Mengatur entitas perusahaan, klasifikasi aplikasi, otentikasi 2-tier (`beyond_company` vs `in_company`), role/permission, dan audit trail:
- `companies` (kolom kunci: `app_blueprint_code`, `has_bsp_integration`)
- `company_app_blueprints` (3 blueprint inti: `APP_3PL_UNIVERSAL`, `APP_WAREHOUSE_DIST`, `APP_COLD_CHAIN_FOOD`)
- `users` (`user_scope`, `company_id`, `is_company_admin`), `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`
- `audits`, `notifications`, `jobs`, `failed_jobs`, `exception_logs`, `request_logs`, `password_resets`, `personal_access_tokens`

### Zona 2 — Shared Master (Terisolasi per `company_id`)
Master data operasional bersama yang terisolasi ketat per perusahaan:
- `trailers`, `vehicle_types`, `drivers`, `location_pools`, `route_templates`, `route_template_stops`, `operation_profiles`
- `vehicle_fuel_logs`, `vehicle_location_logs`, `vehicle_maintenances`, `incident_reports`, `sos`

### Zona 3 — Zona Integrasi BSP (Dipertahankan Utuh)
Seluruh tabel operasional khusus Car Carrier / BSP dipertahankan utuh sebagai zona integrasi tersendiri (ditandai `companies.has_bsp_integration = true`):
- `deliveries`, `delivery_pools`, `delivery_status_histories`, `delivery_asset_logs`
- `loadings`, `loading_details`, `unloadings`
- `car_units`, `cars`, `car_types`, `car_colors`, `car_unit_equipment`, `check_car_unit_equipment`, `check_side_car_units`, `check_side_car_unit_indicators`
- `delivery_check_side_car_unit_positions`, `delivery_check_side_car_unit_position_answers`, `delivery_check_sops`, `delivery_check_sop_answers`, `delivery_check_sop_assistant_drivers`, `delivery_check_sop_drivers`, `delivery_check_sop_people`, `delivery_check_sop_questions`, `delivery_driver_checks`, `log_delivery_driver_checks`, `log_delivery_operator_pools`, `delivery_onroad_callings`, `onroad_calling_steps`, `delivery_trailer_checks`, `delivery_trailer_check_answers`, `delivery_trailer_check_questions`
- `cc_readinesses`, `daily_cc_readinesses`, `mp_readinesses`, `daily_mp_readinesses`
- `trailer_checks`, `trailer_check_answers`, `trailer_check_questions`, `trailler_questions`, `trailler_question_choices`, `trailler_title_questions`, `sop_questions`, `sop_parameters`, `sop_question_parameters`

### Zona 4 — Logistik Umum (`APP_3PL_UNIVERSAL` & `APP_WAREHOUSE_DIST`)
Mesin perpindahan universal, rekonsiliasi stok 3-event, kontrol depo/kontainer, serta penyelesaian biaya/OCR:
- `movement_profiles`, `movement_orders` (kolom `domain_category`, timestamp KPI, jarak/biaya KPI, `container_number`, `eir_number`, `free_time_expires_at`, `yard_rehandle_count`)
- `movement_items`, `movement_transport_links`, `movement_custody_logs`, `movement_documents`, `movement_exceptions`, `movement_outbox_events`
- `movement_ocr_settlements` (siklus `DRAFT → SUBMITTED → CASHIER_VERIFIED → AR_APPROVED → INVOICED`)
- `tracking_events`, `shipments`, `shipment_trip_legs`

### Zona 5 — Cold Chain Khusus (`APP_COLD_CHAIN_FOOD`)
Penyimpanan terstruktur parameter suhu, pre-cooling, MKT, dan kepatuhan rantai dingin:
- `cold_chain_shipments` (relasi 1-to-1 ke `movement_orders`: `temp_regime`, `min_temp_c`, `max_temp_c`, `pre_cooling_passed`, `pre_cooling_temp_c`, `pre_cooling_verified_at`, `delivery_temp_c`, `seal_intact`, `mkt_celsius`, `excursion_count`, `compliance_status`)
- `movement_telemetry_logs` (`reading_stage`: `PRE_COOLING | LOADING | IN_TRANSIT | UNLOADING | EPOD_HANDOFF`)

---

## Relasi Kunci Antar Tabel

```text
companies (id, app_blueprint_code, has_bsp_integration)
  ├──► company_app_blueprints (code)
  ├──► movement_orders (company_id, domain_category)
  │      ├── 1:1 ──► cold_chain_shipments (movement_order_id)   [Zona 5: Cold Chain]
  │      ├── 1:1 ──► movement_ocr_settlements (movement_order_id) [Zona 4: 3PL OCR]
  │      ├── 1:N ──► movement_items / movement_custody_logs / movement_exceptions
  │      └── 1:N ──► movement_transport_links (delivery_id)
  │                     └── N:1 ──► deliveries (id)               [Zona 3: Integrasi BSP]
  └──► deliveries / loadings / car_units (company_id)             [Zona 3: Integrasi BSP]
```
