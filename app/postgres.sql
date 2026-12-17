-- archive 表结构，与现有 PostgreSQL 库 mmfblog_v2 一致。
-- 仅在数据目录首次初始化时由官方镜像自动执行。

CREATE TABLE IF NOT EXISTS public.archive (
    c_id integer NOT NULL,
    c_title character varying(255),
    c_intro text,
    c_content text,
    c_view integer,
    c_posttime timestamp(6) without time zone,
    CONSTRAINT cyxw_archive_pkey PRIMARY KEY (c_id)
);
