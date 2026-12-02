# Database Schema (`docs2_db` / MariaDB-MySQL dump reference)

> **Conventions:** All `id` columns are `int PK AUTO_INCREMENT` unless noted. `-> table.col` denotes a Foreign Key. `ts` = `timestamp NULL`.

---

## 1. Users, Auth & Permissions
- **`user`**: `id`, `firstname varchar(256)`, `surname varchar(256)`, `patronymic varchar(256)?`, `username varchar(256)`, `auth_key varchar(32)?`, `password_hash varchar(256)`, `password_reset_token varchar(256)?`, `email varchar(256)?`, `aka int? -> people.id`, `status int=10`, `created_at ts`, `updated_at ts`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`
- **`permission_function`**: `id`, `name varchar(128)?`, `short_code varchar(32)?`
- **`permission_template`**: `id`, `name varchar(64)?`
- **`permission_template_function`**: `id`, `template_id int? -> permission_template.id`, `function_id int? -> permission_function.id`
- **`permission_token`**: `id`, `user_id int? -> user.id`, `function_id int? -> permission_function.id`, `branch int?`, `start_time datetime?`, `end_time datetime?`
- **`user_permission_function`**: `id`, `user_id int? -> user.id`, `function_id int? -> permission_function.id`, `branch int?`

## 2. People, Staff & Companies
- **`people`**: `id`, `firstname varchar(256)`, `surname varchar(256)`, `patronymic varchar(256)?`, `company_id int? -> company.id`, `position_id int? -> position.id`, `short varchar(10)?`, `branch smallint?`, `birthdate date?`, `sex smallint?`, `genitive_surname varchar(256)?`, `created_at ts`, `updated_at ts`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`
- **`people_stamp`** *(historical snapshot of person's role/company)*: `id`, `people_id int -> people.id`, `surname varchar(256)?`, `genitive_surname varchar(256)?`, `position_id int? -> position.id`, `company_id int? -> company.id`
- **`people_position_company_branch`**: `id`, `people_id int -> people.id`, `position_id int -> position.id`, `company_id int -> company.id`, `branch smallint?`
- **`position`**: `id`, `name varchar(1000)`, `created_at ts`, `updated_at ts`
- **`company`**: `id`, `company_type smallint?` (`1`=educational, `2`=state, `3`=private/sole proprietor), `name varchar(1000)`, `short_name varchar(1000)`, `is_contractor tinyint(1)`, `inn varchar(15)?`, `category_smsp smallint?` (`1`=micro, `2`=small, `3`=medium, `4`=self-employed, `5`=non-SMSP), `comment varchar(256)?`, `last_edit_id int? -> user.id`, `phone_number varchar(12)?`, `email varchar(256)?`, `site varchar(256)?`, `ownership_type smallint?` (`1`=budgetary, `2`=autonomous, `3`=state-owned/kazennoe, `4`=unitary, `5`=NPO, `6`=non-standard, `7`=LLC/OOO, `8`=IE/IP, `9`=PJSC/PAO, `10`=JSC/AO, `11`=CJSC/ZAO, `12`=individual, `13`=other), `okved varchar(12)?`, `head_fio varchar(256)?`, `created_at ts`, `updated_at ts`
- **`russian_names`**: `ID int PK`, `Name varchar(1024)?`, `Sex varchar(10)?`, `PeoplesCount int?`, `WhenPeoplesCount date?`, `Source varchar(1024)?`

## 3. Infrastructure & Responsibility
- **`auditorium`**: `id`, `name varchar(16)?`, `square double?`, `text varchar(128)?`, `capacity int?`, `is_education tinyint(1)?`, `branch smallint?`, `include_square tinyint(1)?`, `window_count smallint?`, `auditorium_type smallint?`
- **`local_responsibility`**: `id`, `responsibility_type smallint?`, `branch smallint?`, `auditorium_id int? -> auditorium.id`, `quant smallint?`, `people_stamp_id int? -> people_stamp.id`, `regulation_id int? -> regulation.id`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`
- **`legacy_responsible`**: `id`, `people_stamp_id int? -> people_stamp.id`, `responsibility_type smallint?`, `branch smallint?`, `auditorium_id int? -> auditorium.id`, `quant smallint?`, `start_date date?`, `end_date date?`, `order_id int? -> document_order.id`

## 4. Document Flow (Orders, Incoming, Outgoing, Regulations)
- **`document_order`**: `id`, `order_copy_id int?`, `order_number varchar(255)?`, `order_postfix varchar(255)?`, `order_name varchar(10000)?`, `order_date date?`, `signed_id int? -> people_stamp.id`, `bring_id int? -> people_stamp.id`, `executor_id int? -> people_stamp.id`, `key_words varchar(1000)?`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`, `type smallint?`, `state smallint?`, `nomenclature_id int?`, `study_type smallint?`, `preamble int?`
- **`document_in`**: `id`, `local_number int`, `local_postfix smallint?`, `local_date date`, `real_number varchar(64)?`, `real_date date`, `correspondent_id int? -> people_stamp.id`, `position_id int? -> position.id`, `company_id int? -> company.id`, `document_theme varchar(10000)`, `signed_id int? -> people_stamp.id`, `target varchar(256)?`, `get_id int? -> user.id`, `send_method smallint?`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`, `key_words varchar(512)?`, `need_answer tinyint(1)?`
- **`document_out`**: `id`, `document_number int`, `document_postfix smallint?`, `document_date date`, `document_name varchar(1000)`, `document_theme varchar(1000)`, `correspondent_id int? -> people_stamp.id`, `position_id int? -> position.id`, `company_id int? -> company.id`, `signed_id int? -> people_stamp.id`, `executor_id int? -> people_stamp.id`, `send_method smallint?`, `sent_date date`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`, `key_words varchar(512)?`, `is_answer tinyint(1)?`
- **`in_out_documents`**: `id`, `document_in_id int -> document_in.id`, `document_out_id int? -> document_out.id`, `date date?`, `responsible_id int? -> people_stamp.id`
- **`regulation`**: `id`, `date date?`, `name varchar(512)?`, `short_name varchar(256)?`, `order_id int?`, `ped_council_date date?`, `ped_council_number int?`, `par_council_date date?`, `state smallint?` (`0`=expired/invalid, `1`=active), `regulation_type smallint?` (`1`=regulations/instructions/rules, `2`=event regulations), `scan varchar(512)?`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`, `created_at ts`, `updated_at ts`
- **`expire`**: `id`, `active_regulation_id int? -> document_order.id`, `expire_regulation_id int? -> regulation.id`, `expire_order_id int? -> document_order.id`, `document_type int?` (`1`=Order, `2`=Outgoing, `3`=Incoming, `4`=Regulation, `5`=Event regulation), `expire_type int?` (`1`=Revoked/Expired, `2`=Amended)
- **`order_people`**: `id`, `people_id int -> people_stamp.id`, `order_id int? -> document_order.id`
- **`order_event_generate`**: `id`, `order_id int -> document_order.id`, `purpose int?`, `doc_event int?`, `resp_people_info_id int? -> people_stamp.id`, `extra_resp_insert_id int? -> people_stamp.id`, `time_provision_day int?`, `time_insert_day int?`, `extra_resp_method_id int? -> people_stamp.id`, `extra_resp_info_stuff_id int? -> people_stamp.id`, `document_details text?`
- **`order_training_group_participant`**: `id`, `training_group_participant_out_id int? -> training_group_participant.id`, `training_group_participant_in_id int? -> training_group_participant.id`, `order_id int -> document_order.id`

## 5. Education (Programs, Groups, Lessons, Certificates)
- **`training_program`**: `id`, `name varchar(1024)?`, `thematic_direction smallint?`, `level smallint?`, `ped_council_date date?`, `ped_council_number varchar(128)?`, `author_id int? -> people_stamp.id`, `capacity smallint unsigned?`, `hour_capacity smallint unsigned?`, `student_left_age float?`, `student_right_age smallint unsigned?`, `focus smallint unsigned?`, `allow_remote smallint unsigned?`, `actual tinyint(1)?`, `certificate_type smallint unsigned?`, `description varchar(10000)?`, `key_words varchar(1024)?`, `is_network tinyint(1)?`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`, `created_at ts`, `updated_at ts`
- **`author_program`**: `id`, `author_id int? -> people_stamp.id`, `training_program_id int? -> training_program.id`
- **`branch_program`**: `id`, `branch smallint?`, `training_program_id int? -> training_program.id`
- **`thematic_plan`**: `id`, `theme varchar(10000)?`, `training_program_id int? -> training_program.id`, `control_type smallint?`
- **`training_group`**: `id`, `number varchar(64)?`, `training_program_id int? -> training_program.id`, `start_date date?`, `finish_date date?`, `open tinyint(1)?`, `budget tinyint(1)?`, `branch smallint?`, `order_stop tinyint(1)?`, `archive tinyint(1)=0`, `protection_date date?`, `protection_confirm tinyint(1)?`, `is_network tinyint(1)?`, `state smallint?` (`0`=basic info filled, `1`=students & schedule loaded, `2`=defense data filled, `3`=certificates issued, `4`=expelled & archived), `creator_id int? -> user.id`, `last_edit_id int? -> user.id`
- **`teacher_group`**: `id`, `teacher_id int? -> people_stamp.id`, `training_group_id int? -> training_group.id`
- **`training_group_expert`**: `id`, `expert_id int? -> people_stamp.id`, `training_group_id int? -> training_group.id`, `expert_type smallint?`
- **`training_group_lesson`**: `id`, `lesson_date date?`, `lesson_start_time time?`, `lesson_end_time time?`, `duration smallint?`, `branch smallint?`, `auditorium_id int? -> auditorium.id`, `training_group_id int? -> training_group.id`
- **`lesson_theme`**: `id`, `training_group_lesson_id int? -> training_group_lesson.id`, `thematic_plan_id int? -> thematic_plan.id`, `teacher_id int? -> people_stamp.id`
- **`training_group_participant`**: `id`, `participant_id int? -> foreign_event_participants.id`, `send_method smallint?`, `training_group_id int? -> training_group.id`, `status smallint?`, `success tinyint(1)?`, `points int?`, `group_project_themes_id int? -> group_project_themes.id`
- **`visit`**: `id`, `lessons longtext(json)?`, `training_group_participant_id int? -> training_group_participant.id`
- **`project_theme`**: `id`, `name varchar(1000)`, `description varchar(2048)?`, `created_at ts`, `updated_at ts`, `project_type smallint?`
- **`group_project_themes`**: `id`, `training_group_id int? -> training_group.id`, `project_theme_id int? -> project_theme.id`, `confirm tinyint(1)?`
- **`certificate_templates`**: `id`, `name varchar(128)`, `path varchar(256)`, `created_at ts`, `updated_at ts`
- **`certificate`**: `id`, `certificate_number int?`, `certificate_template_id int? -> certificate_templates.id`, `training_group_participant_id int? -> training_group_participant.id`, `status smallint?`

## 6. Events, Competitions & Participants
- **`foreign_event_participants`** *(students/participants)*: `id`, `firstname varchar(64)`, `surname varchar(64)`, `patronymic varchar(64)?`, `birthdate varchar(256)`, `sex smallint` (`0`=male, `1`=female), `is_true smallint?`, `guaranteed_true smallint?`, `email varchar(256)?`, `created_at ts`, `updated_at ts`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`, `benefits int=0`
- **`personal_data_participant`**: `id`, `participant_id int? -> foreign_event_participants.id`, `personal_data smallint?`, `status tinyint(3)?`
- **`event`** *(internal events)*: `id`, `name varchar(512)?`, `start_date date?`, `finish_date date?`, `event_type smallint?`, `event_form smallint?`, `event_level smallint?`, `event_way smallint?`, `address varchar(1024)?`, `is_federal tinyint(1)?`, `responsible1_id int? -> people_stamp.id`, `responsible2_id int? -> people_stamp.id`, `key_words varchar(1024)?`, `comment varchar(1024)?`, `order_id int? -> document_order.id`, `regulation_id int? -> regulation.id`, `contains_education tinyint(1)?`, `participation_scope smallint?`, `child_participants_count int?`, `child_rst_participants_count int?`, `teacher_participants_count int?`, `other_participants_count int?`, `age_left_border float?`, `age_right_border smallint?`, `creator_id int? -> user.id`, `created_at ts`, `updated_at ts`, `last_edit_id int? -> user.id`
- **`event_branch`**: `id`, `event_id int? -> event.id`, `branch smallint?`
- **`event_group`**: `id`, `event_id int? -> event.id`, `training_group_id int? -> training_group.id`
- **`event_scope`**: `id`, `event_id int? -> event.id`, `participation_scope smallint?`
- **`event_training_group`**: `id`, `event_id int? -> event.id`, `training_group_id int? -> training_group.id`
- **`foreign_event`** *(external competitions/olympiads)*: `id`, `order_participant_id int? -> document_order.id`, `name varchar(1000)`, `organizer_id int? -> company.id`, `begin_date date`, `end_date date`, `city varchar(128)?`, `format smallint?`, `level smallint?`, `minister smallint?`, `min_age int?`, `max_age int?`, `key_words varchar(10000)?`, `escort_id int? -> people_stamp.id`, `add_order_participant_id int? -> document_order.id`, `order_business_trip_id int? -> document_order.id`, `creator_id int? -> user.id`, `last_edit_id int? -> user.id`
- **`act_participant`**: `id`, `teacher_id int?`, `teacher2_id int?`, `focus int?`, `type int?`, `nomination varchar(1000)?`, `team_name_id int?`, `form int?`, `foreign_event_id int? -> foreign_event.id (ON DELETE CASCADE)`, `allow_remote int?`
- **`act_participant_branch`**: `id`, `act_participant_id int -> act_participant.id`, `branch int?`
- **`squad_participant`**: `id`, `act_participant_id int`, `participant_id int?`
- **`team_name`**: `id`, `name varchar(1000)`, `foreign_event_id int?`
- **`participant_achievement`**: `id`, `act_participant_id int? -> act_participant.id`, `achievement varchar(1024)?`, `type smallint?`, `cert_number varchar(256)?`, `nomination varchar(512)?`, `date date?`

## 7. System, Polymorphic & Misc Tables
- **`files`** *(polymorphic attachments)*: `id`, `table_name varchar(64)?`, `table_row_id int?`, `file_type varchar(32)?`, `filepath varchar(256)?`
- **`errors`**: `id`, `error int?`, `table_name varchar(128)?`, `table_row_id int?`, `create_datetime datetime?`, `was_amnesty tinyint(1)=0`, `branch smallint?`, `state smallint?`
- **`object_states`** *(pessimistic row locks)*: `id`, `table_name varchar(128)?`, `table_row_id smallint?`, `state smallint?` (`0`=available, `1`=open for read, `2`=open for write), `last_lock_time datetime?`
- **`log`**: `id`, `datetime datetime?`, `level smallint?`, `type smallint?`, `user_id int? -> user.id`, `text text?`, `add_data longtext(json)?`
- **`characteristic_object`**: `id`, `name varchar(128)`, `value_type smallint` (`1`=int, `2`=float, `3`=string, `4`=bool, `5`=date, `6`=file, `7`=dropdown)
- **`complex`**: `id`, `name varchar(256)`, `created_at ts`, `updated_at ts`
- **`entry`**: `id`, `amount int`, `created_at ts`, `updated_at ts`
- **`product_union`**: `id`, `name varchar(256)`, `count int`, `average_price double?`, `average_cost double?`, `date date?`, `created_at ts`, `updated_at ts`
- **`bot_message`**: `id`, `text text`
- **`patchnotes`**: `id`, `first_number int`, `second_number int`, `date date`, `text text`, `created_at ts`, `updated_at ts`
- **`migration`**: `version varchar(180) PK`, `apply_time int?`