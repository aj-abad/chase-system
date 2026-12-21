-- Chase migration sources SHA-256 50C5BE367915407DE9C02A3D6688F52FC45CB891E1BEA30A1C2E14D387E884B6
--
-- PostgreSQL database dump
--


-- Dumped from database version 16.16 (Debian 16.16-1.pgdg13+1)
-- Dumped by pg_dump version 16.16 (Debian 16.16-1.pgdg13+1)

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: public; Type: SCHEMA; Schema: -; Owner: -
--



--
-- Name: invoicing_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.invoicing_kind AS ENUM (
    'merged',
    'per_order'
);


--
-- Name: item_type_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.item_type_kind AS ENUM (
    'A',
    'B',
    'C',
    'O',
    '1'
);


--
-- Name: location_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.location_kind AS ENUM (
    'STOCKROOM',
    'SELLING AREA',
    'BAD ORDER'
);


--
-- Name: pay_type_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.pay_type_kind AS ENUM (
    'CASH',
    'CREDIT'
);


--
-- Name: picklist_type_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.picklist_type_kind AS ENUM (
    'delivery',
    'counter_sale'
);


--
-- Name: return_type_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.return_type_kind AS ENUM (
    'B.O.',
    'GOOD',
    'LOOSE'
);


--
-- Name: tag_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.tag_kind AS ENUM (
    'I',
    'C'
);


--
-- Name: transaction_type_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.transaction_type_kind AS ENUM (
    'S',
    'D',
    'R'
);


--
-- Name: uom_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.uom_kind AS ENUM (
    'PC',
    'CS',
    'WH',
    'XX',
    'PCS',
    '24',
    'P',
    '+',
    '.PC',
    'PCF',
    'PPC',
    'TPC',
    '\'
);


--
-- Name: volume_uom_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.volume_uom_kind AS ENUM (
    'L',
    'ML'
);


--
-- Name: weight_uom_kind; Type: TYPE; Schema: public; Owner: -
--

CREATE TYPE public.weight_uom_kind AS ENUM (
    'KG',
    'G'
);


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: acc_banks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.acc_banks (
    id bigint NOT NULL,
    bank_name character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: acc_banks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.acc_banks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: acc_banks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.acc_banks_id_seq OWNED BY public.acc_banks.id;


--
-- Name: acc_companies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.acc_companies (
    id bigint NOT NULL,
    legacy_company_id integer,
    company_code character varying(20),
    company_name character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: acc_companies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.acc_companies_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: acc_companies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.acc_companies_id_seq OWNED BY public.acc_companies.id;


--
-- Name: add_ons; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.add_ons (
    id bigint NOT NULL,
    code character varying(2) NOT NULL,
    name character varying(20),
    amount numeric(13,2),
    max_amount numeric(13,2),
    before_amount boolean,
    before_vat boolean,
    type character varying(1),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: add_ons_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.add_ons_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: add_ons_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.add_ons_id_seq OWNED BY public.add_ons.id;


--
-- Name: ap_deductions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ap_deductions (
    id bigint NOT NULL,
    name character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: ap_deductions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ap_deductions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ap_deductions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ap_deductions_id_seq OWNED BY public.ap_deductions.id;


--
-- Name: ar_codes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ar_codes (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: ar_codes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ar_codes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ar_codes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ar_codes_id_seq OWNED BY public.ar_codes.id;


--
-- Name: ar_ledger_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ar_ledger_items (
    id bigint NOT NULL,
    ar_ledger_id bigint NOT NULL,
    si_number integer NOT NULL,
    sales_invoice_id bigint,
    doc_date date,
    si_date date,
    customer_code character varying(15),
    company character varying(50),
    remarks character varying(100),
    si_amount numeric(13,2),
    si_vat numeric(13,2),
    si_qty numeric(13,2),
    si_cost numeric(13,2),
    return_amount numeric(13,2),
    pay_amount numeric(13,2),
    balance numeric(13,2),
    payment_method character varying(10),
    payment_method_amount numeric(13,2),
    pay_ref_no character varying(20),
    pay_ref_date date,
    pay_reference character varying(30),
    ar_do character varying(15),
    ar_date date,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    pay_status_id bigint,
    ar_user_id bigint,
    salesman_id bigint,
    is_processed boolean
);


--
-- Name: ar_ledger_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ar_ledger_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ar_ledger_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ar_ledger_items_id_seq OWNED BY public.ar_ledger_items.id;


--
-- Name: ar_ledgers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ar_ledgers (
    id bigint NOT NULL,
    collector_code character varying(15),
    collector_name character varying(30),
    total_si numeric(13,2),
    total_collection numeric(13,2),
    arp_no integer,
    arp_date date,
    rs_no integer,
    rs_tag boolean,
    posted_at timestamp(0) without time zone,
    cancelled_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    deleted_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    cancelled_by_id bigint,
    route_id bigint,
    invoice_effects_applied boolean DEFAULT true NOT NULL
);


--
-- Name: ar_ledgers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ar_ledgers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ar_ledgers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ar_ledgers_id_seq OWNED BY public.ar_ledgers.id;


--
-- Name: ar_payment_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ar_payment_items (
    id bigint NOT NULL,
    ar_payment_id bigint NOT NULL,
    si_number character varying(20) NOT NULL,
    sales_invoice_id bigint,
    check_no character varying(20),
    customer_code character varying(15),
    company character varying(50),
    ar_type character varying(1),
    gross_amount numeric(13,2),
    balance numeric(13,2),
    cash_amount numeric(13,2),
    check_amount numeric(13,2),
    cm_amount numeric(13,2),
    cn_amount numeric(13,2),
    partial_amount numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: ar_payment_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ar_payment_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ar_payment_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ar_payment_items_id_seq OWNED BY public.ar_payment_items.id;


--
-- Name: ar_payments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ar_payments (
    id bigint NOT NULL,
    doc_date date,
    delivery_date date,
    arl_doc integer,
    rs_doc integer,
    amount_arl numeric(13,2),
    amount_rs numeric(13,2),
    amount_paid numeric(13,2),
    amount_ar numeric(13,2),
    rs_cash numeric(13,2),
    rs_check numeric(13,2),
    pay_cash numeric(13,2),
    pay_check numeric(13,2),
    pay_cm numeric(13,2),
    pay_cn numeric(13,2),
    ar_count smallint,
    si_count integer,
    paid_count integer,
    check_count smallint,
    offset_cash numeric(13,2),
    offset_check numeric(13,2),
    offset_total numeric(13,2),
    collector_code character varying(15),
    ao_code character varying(15),
    posted_at timestamp(0) without time zone,
    ar_ledger_id bigint,
    remittance_id bigint,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    posted_by_id bigint,
    verified_at timestamp(0) without time zone,
    verified_by_id bigint
);


--
-- Name: ar_payments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ar_payments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ar_payments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ar_payments_id_seq OWNED BY public.ar_payments.id;


--
-- Name: areas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.areas (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    name character varying(30),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: areas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.areas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: areas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.areas_id_seq OWNED BY public.areas.id;


--
-- Name: audit_trails; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.audit_trails (
    id bigint NOT NULL,
    user_id bigint,
    auditable_type character varying(100) NOT NULL,
    auditable_id bigint NOT NULL,
    action character varying(20) NOT NULL,
    old_values jsonb,
    new_values jsonb,
    metadata jsonb,
    created_at timestamp(0) without time zone NOT NULL
);


--
-- Name: audit_trails_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.audit_trails_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: audit_trails_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.audit_trails_id_seq OWNED BY public.audit_trails.id;


--
-- Name: bad_order_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.bad_order_types (
    id bigint NOT NULL,
    code character varying(20) NOT NULL,
    sms_code smallint,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: bad_order_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.bad_order_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: bad_order_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.bad_order_types_id_seq OWNED BY public.bad_order_types.id;


--
-- Name: banks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.banks (
    id bigint NOT NULL,
    code character varying(5) NOT NULL,
    name character varying(20),
    address character varying(50),
    remarks character varying(50),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: banks_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.banks_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: banks_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.banks_id_seq OWNED BY public.banks.id;


--
-- Name: branches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.branches (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    name character varying(40),
    address_1 character varying(40),
    address_2 character varying(40),
    phone_1 character varying(15),
    phone_2 character varying(15),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: branches_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.branches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: branches_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.branches_id_seq OWNED BY public.branches.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration integer NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration integer NOT NULL
);


--
-- Name: cash_denominations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cash_denominations (
    id bigint NOT NULL,
    payment_remittance_id bigint NOT NULL,
    amount_1000 numeric(13,2),
    quantity_1000 integer,
    amount_500 numeric(13,2),
    quantity_500 integer,
    amount_200 numeric(13,2),
    quantity_200 integer,
    amount_100 numeric(13,2),
    quantity_100 numeric(13,2),
    amount_50 numeric(13,2),
    quantity_50 integer,
    amount_20 numeric(13,2),
    quantity_20 integer,
    coins numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: cash_denominations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cash_denominations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cash_denominations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cash_denominations_id_seq OWNED BY public.cash_denominations.id;


--
-- Name: cashier_deposits; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cashier_deposits (
    id bigint NOT NULL,
    legacy_doc_no integer,
    deposit_date date,
    deposit_type character varying(10),
    deposit_account character varying(20),
    deposit_reference character varying(20),
    amount numeric(13,2),
    created_by bigint,
    updated_by bigint,
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    denom_1000 integer,
    denom_500 integer,
    denom_200 integer,
    denom_100 integer,
    denom_50 integer,
    denom_20 integer,
    denom_10 integer,
    denom_5 integer,
    denom_1 integer,
    denom_coins numeric(13,2),
    remarks character varying(100)
);


--
-- Name: cashier_deposits_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cashier_deposits_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cashier_deposits_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cashier_deposits_id_seq OWNED BY public.cashier_deposits.id;


--
-- Name: cashier_switchings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cashier_switchings (
    id bigint NOT NULL,
    legacy_doc_no integer,
    customer_id bigint,
    doc_date date,
    withdrawn_type character varying(10),
    replacement_type character varying(10),
    withdrawn_amount numeric(13,2),
    withdrawn_check_no character varying(20),
    withdrawn_check_date date,
    withdrawn_bank character varying(50),
    withdrawn_check_class character varying(10),
    replacement_amount numeric(13,2),
    replacement_check_no character varying(20),
    replacement_check_date date,
    replacement_bank character varying(50),
    replacement_check_class character varying(10),
    replacement_deposit_account character varying(20),
    deposit_doc_no integer,
    deposit_date date,
    remarks character varying(100),
    cancelled_reason character varying(30),
    created_by bigint,
    updated_by bigint,
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint
);


--
-- Name: cashier_switchings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cashier_switchings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cashier_switchings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cashier_switchings_id_seq OWNED BY public.cashier_switchings.id;


--
-- Name: categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.categories (
    id bigint NOT NULL,
    classification_id bigint NOT NULL,
    legacy_code integer NOT NULL,
    name character varying(25) NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.categories_id_seq OWNED BY public.categories.id;


--
-- Name: chart_accounts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.chart_accounts (
    id bigint NOT NULL,
    account_code character varying(30) NOT NULL,
    account_description character varying(255),
    account_title character varying(255),
    account_type character varying(5),
    subsidized character varying(5),
    status character varying(5),
    debit numeric(15,2),
    credit numeric(15,2),
    balance numeric(15,2),
    ledger_count bigint,
    has_source character varying(5),
    is_bank character varying(5),
    expense_type character varying(255),
    header character varying(255),
    sub_header character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: chart_accounts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.chart_accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: chart_accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.chart_accounts_id_seq OWNED BY public.chart_accounts.id;


--
-- Name: cheque_applications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cheque_applications (
    id bigint NOT NULL,
    cheque_id bigint NOT NULL,
    sales_invoice_id bigint,
    si_number character varying(20),
    amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    ar_payment_item_id bigint
);


--
-- Name: cheque_applications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cheque_applications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cheque_applications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cheque_applications_id_seq OWNED BY public.cheque_applications.id;


--
-- Name: cheques; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cheques (
    id bigint NOT NULL,
    ar_payment_item_id bigint,
    legacy_doc_no integer,
    cheque_no character varying(25),
    customer_id bigint,
    bank character varying(50),
    cheque_date date,
    maturity_date date,
    received_date date,
    amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    applied_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    cheque_type character varying(10),
    status character varying(12),
    ar_applied boolean DEFAULT false NOT NULL,
    depository_account character varying(50),
    deposited_date date,
    cleared_date date,
    bounced_date date,
    bounce_reason character varying(50),
    replacement_cheque_id bigint,
    remarks character varying(100),
    cancelled_reason character varying(30),
    doc_status_id bigint,
    created_by bigint,
    updated_by bigint,
    posted_by_id bigint,
    posted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    cashier_deposit_id bigint
);


--
-- Name: cheques_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cheques_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cheques_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cheques_id_seq OWNED BY public.cheques.id;


--
-- Name: classifications; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.classifications (
    id bigint NOT NULL,
    department_id bigint NOT NULL,
    legacy_code integer NOT NULL,
    name character varying(25),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: classifications_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.classifications_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: classifications_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.classifications_id_seq OWNED BY public.classifications.id;


--
-- Name: cn_customers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cn_customers (
    id bigint NOT NULL,
    legacy_code character varying(30),
    cn_location_id bigint,
    legacy_location_id integer,
    customer_type character varying(20),
    name character varying(255),
    first_name character varying(255),
    last_name character varying(255),
    middle_initial character varying(10),
    address character varying(255),
    date_of_birth date,
    place_of_birth character varying(255),
    sex character varying(5),
    civil_status character varying(20),
    citizenship character varying(255),
    occupation character varying(255),
    company_name character varying(255),
    company_address character varying(255),
    nature_of_business character varying(255),
    business_reg_no character varying(255),
    reference_person character varying(255),
    reference_phone_no character varying(255),
    guarantor character varying(255),
    guarantor_address character varying(255),
    bank_reference character varying(255),
    terms integer,
    credit_limit numeric(15,2),
    date_open date,
    expiration_date date,
    approved_by character varying(255),
    remarks character varying(255),
    cust_balance numeric(15,2),
    pdc_balance numeric(15,2),
    cust_ledger_num bigint,
    pdc_ledger_num bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: cn_customers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cn_customers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cn_customers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cn_customers_id_seq OWNED BY public.cn_customers.id;


--
-- Name: cn_locations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cn_locations (
    id bigint NOT NULL,
    legacy_location_id integer,
    name character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: cn_locations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cn_locations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cn_locations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cn_locations_id_seq OWNED BY public.cn_locations.id;


--
-- Name: companies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.companies (
    id bigint NOT NULL,
    name character varying(50),
    address character varying(50),
    tin character varying(20),
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: companies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.companies_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: companies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.companies_id_seq OWNED BY public.companies.id;


--
-- Name: cost_histories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cost_histories (
    id bigint NOT NULL,
    item_id bigint,
    supplier_cost numeric(13,2),
    disc_1 numeric(7,2),
    disc_2 numeric(7,2),
    disc_3 numeric(7,2),
    disc_4 numeric(7,2),
    disc_5 numeric(7,2),
    disc_amount numeric(13,2),
    add_1 numeric(7,2),
    add_2 numeric(7,2),
    add_3 numeric(7,2),
    add_4 numeric(7,2),
    add_5 numeric(7,2),
    add_amount numeric(13,2),
    cost_add numeric(13,2),
    cost_disc numeric(13,2),
    vat_type smallint,
    vatable numeric(13,2),
    vat numeric(13,2),
    cost_net numeric(13,2),
    unit_cost_net numeric(13,2),
    sel_price_1 numeric(13,2),
    sel_price_2 numeric(13,2),
    sel_price_3 numeric(13,2),
    sel_price_4 numeric(13,2),
    sel_price_5 numeric(13,2),
    sel_price_6 numeric(13,2),
    sel_price_7 numeric(13,2),
    sel_price_8 numeric(13,2),
    sel_price_9 numeric(13,2),
    sel_price_10 numeric(13,2),
    markup_1 numeric(7,2),
    markup_2 numeric(7,2),
    markup_3 numeric(7,2),
    markup_4 numeric(7,2),
    markup_5 numeric(7,2),
    markup_6 numeric(7,2),
    markup_7 numeric(7,2),
    markup_8 numeric(7,2),
    markup_9 numeric(7,2),
    markup_10 numeric(7,2),
    change_date date,
    old_cost numeric(13,2),
    new_cost numeric(13,2),
    module character varying(20),
    legacy_updated_at timestamp(0) without time zone,
    rec_no integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    updated_by_id bigint
);


--
-- Name: cost_histories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.cost_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: cost_histories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.cost_histories_id_seq OWNED BY public.cost_histories.id;


--
-- Name: credit_memo_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.credit_memo_items (
    id bigint NOT NULL,
    credit_memo_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    discount_code smallint,
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_additional numeric(13,2),
    discount_amount numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    si_qty numeric(13,2),
    si_conversion numeric(7,2),
    return_type public.return_type_kind,
    location public.location_kind,
    supplier_cost numeric(13,2),
    item_type character varying(1),
    taxable boolean,
    with_serial boolean,
    with_expiry boolean,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    scan_qty numeric(13,2),
    scan_conversion numeric(13,2),
    tag public.tag_kind,
    si_rec_no integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint,
    salesman_id bigint,
    is_processed boolean
);


--
-- Name: credit_memo_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.credit_memo_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: credit_memo_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.credit_memo_items_id_seq OWNED BY public.credit_memo_items.id;


--
-- Name: credit_memos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.credit_memos (
    id bigint NOT NULL,
    cm_date date,
    si_number integer,
    si_date date,
    si_amount numeric(13,2),
    ref_no character varying(15),
    ref_date date,
    location public.location_kind,
    customer_id bigint,
    company character varying(50),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2),
    discount_code smallint,
    percent_discount_1 numeric(13,2),
    percent_discount_2 numeric(13,2),
    percent_discount_3 numeric(13,2),
    percent_discount_4 numeric(13,2),
    percent_discount_5 numeric(13,2),
    additional_discount numeric(13,2),
    item_amount numeric(13,2),
    cm_amount numeric(13,2),
    cm_vat numeric(13,2),
    cm_qty numeric(13,2),
    cm_cost numeric(13,2),
    total_charge numeric(13,2),
    discount_amount numeric(13,2),
    item_discount_amount numeric(13,2),
    doc_type character varying(20),
    scan_tag boolean,
    van_delivery_doc integer,
    volume numeric(7,2),
    volume_uom public.volume_uom_kind,
    weight numeric(7,2),
    weight_uom public.weight_uom_kind,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    salesman_id bigint,
    customer_group_id bigint,
    pickup_authority_id bigint,
    source character varying(8)
);


--
-- Name: credit_memos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.credit_memos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: credit_memos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.credit_memos_id_seq OWNED BY public.credit_memos.id;


--
-- Name: credit_note_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.credit_note_items (
    id bigint NOT NULL,
    credit_note_id bigint NOT NULL,
    legacy_detail_id integer,
    sequence_no integer,
    credit_date date,
    description text,
    amount numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: credit_note_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.credit_note_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: credit_note_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.credit_note_items_id_seq OWNED BY public.credit_note_items.id;


--
-- Name: credit_notes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.credit_notes (
    id bigint NOT NULL,
    doc_status_id bigint,
    pay_status_id bigint,
    legacy_cn_id integer,
    legacy_doc_no character varying(40),
    credit_date date,
    doc_date date,
    customer_code character varying(20),
    customer_id bigint,
    total_amount numeric(13,2),
    site_code character varying(20),
    principal_code character varying(20),
    program_code character varying(20),
    prepared_by character varying(255),
    title_1 character varying(255),
    title_2 character varying(255),
    title_3 character varying(255),
    title_4 character varying(255),
    printed_copy smallint,
    is_draft character varying(3),
    legacy_lookup_id integer,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    unposted_reason character varying(100)
);


--
-- Name: credit_notes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.credit_notes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: credit_notes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.credit_notes_id_seq OWNED BY public.credit_notes.id;


--
-- Name: customer_discounts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customer_discounts (
    id bigint NOT NULL,
    customer_id bigint NOT NULL,
    supplier_id bigint,
    supplier_name character varying(50),
    discount_1 numeric(8,2),
    discount_2 numeric(8,2),
    discount_3 numeric(8,2),
    discount_4 numeric(8,2),
    discount_5 numeric(8,2),
    discount_additional numeric(8,2),
    discount_amount numeric(13,2),
    discount_tag character varying(10),
    funding_source character varying(20),
    legacy_disc_code smallint,
    promo_tag smallint,
    start_date date,
    end_date date,
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: customer_discounts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customer_discounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_discounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customer_discounts_id_seq OWNED BY public.customer_discounts.id;


--
-- Name: customer_groups; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customer_groups (
    id bigint NOT NULL,
    code character varying(25) NOT NULL,
    name character varying(25) NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: customer_groups_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customer_groups_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_groups_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customer_groups_id_seq OWNED BY public.customer_groups.id;


--
-- Name: customer_histories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customer_histories (
    id bigint NOT NULL,
    control_no integer,
    customer_id bigint,
    transaction_date date,
    action character varying(10),
    type character varying(10),
    transaction_type character varying(10),
    doc_no integer,
    ref_no character varying(10),
    ref_date date,
    description character varying(60),
    amount numeric(13,2),
    amount_2 numeric(13,2),
    balance numeric(13,2),
    doc_ref_no character varying(20),
    doc_ref_date date,
    posted_at timestamp(0) without time zone,
    rec_no integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    posted_by_id bigint
);


--
-- Name: customer_histories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customer_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_histories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customer_histories_id_seq OWNED BY public.customer_histories.id;


--
-- Name: customer_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customer_types (
    id bigint NOT NULL,
    code character varying(25) NOT NULL,
    name character varying(25) NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: customer_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customer_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customer_types_id_seq OWNED BY public.customer_types.id;


--
-- Name: customer_value_cards; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customer_value_cards (
    id bigint NOT NULL,
    customer_id bigint NOT NULL,
    card_number character varying(20) NOT NULL,
    status character varying(10) DEFAULT 'active'::character varying NOT NULL,
    enrolled_at date NOT NULL,
    expires_at date,
    total_earned numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    total_claimed numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    remarks character varying(100),
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: customer_value_cards_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customer_value_cards_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customer_value_cards_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customer_value_cards_id_seq OWNED BY public.customer_value_cards.id;


--
-- Name: customers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.customers (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    name character varying(40),
    address_1 character varying(50),
    address_2 character varying(50),
    area_code character varying(4),
    zip_code character varying(4),
    price_matrix smallint,
    price_scheme smallint,
    remarks character varying(30),
    account_number character varying(25),
    contact character varying(50),
    email character varying(60),
    phone_1 character varying(20),
    phone_2 character varying(20),
    phone_3 character varying(20),
    salesman_id bigint,
    customer_group_id bigint,
    customer_type_id bigint,
    discount_1 numeric(8,2),
    discount_2 numeric(8,2),
    discount_3 numeric(8,2),
    terms numeric(8,2),
    terms_description character varying(10),
    credit_limit numeric(13,2),
    credit_balance numeric(13,2),
    credit_memo numeric(13,2),
    deposit numeric(13,2),
    principal_amount numeric(13,2),
    penalty_amount numeric(13,2),
    due_amount numeric(13,2),
    due_date date,
    tin character varying(30),
    status character varying(10),
    senior boolean DEFAULT false NOT NULL,
    points_enabled boolean DEFAULT false NOT NULL,
    credit_enabled boolean DEFAULT false NOT NULL,
    wholesale boolean DEFAULT false NOT NULL,
    discount_enabled boolean DEFAULT false NOT NULL,
    pay_type public.pay_type_kind,
    sc numeric(13,2),
    penalty numeric(13,2),
    penalty_addon numeric(13,2),
    credit_range_1_from smallint,
    credit_range_1_to smallint,
    credit_range_2_from smallint,
    credit_range_2_to smallint,
    pay_count smallint,
    payment_schedule_1 smallint,
    payment_schedule_2 smallint,
    picture_path character varying(50),
    area_name character varying(30),
    print_type smallint,
    invoicing public.invoicing_kind,
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    route_id bigint
);


--
-- Name: customers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.customers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: customers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.customers_id_seq OWNED BY public.customers.id;


--
-- Name: damage_memo_details; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.damage_memo_details (
    id bigint NOT NULL,
    damage_memo_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    unit_cost numeric(13,2),
    item_cost numeric(13,2),
    scanned_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    scanned_by_id bigint
);


--
-- Name: damage_memo_details_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.damage_memo_details_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: damage_memo_details_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.damage_memo_details_id_seq OWNED BY public.damage_memo_details.id;


--
-- Name: damage_memo_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.damage_memo_items (
    id bigint NOT NULL,
    damage_memo_id bigint NOT NULL,
    line_number integer NOT NULL,
    dm_date date,
    rr_no integer,
    rr_date date,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    discount_code smallint,
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_additional numeric(13,2),
    discount_amount numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    rr_qty numeric(13,2),
    rr_conversion numeric(13,2),
    return_type public.return_type_kind,
    location public.location_kind,
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    rr_rec_no integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint,
    scan_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL
);


--
-- Name: damage_memo_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.damage_memo_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: damage_memo_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.damage_memo_items_id_seq OWNED BY public.damage_memo_items.id;


--
-- Name: damage_memos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.damage_memos (
    id bigint NOT NULL,
    doc_date date,
    location public.location_kind,
    remarks character varying(100),
    supplier_id bigint,
    rr_no integer,
    rr_date date,
    rr_amount numeric(13,2),
    ref_no character varying(15),
    ref_date date,
    gross_amount numeric(13,2),
    discount_code smallint,
    percent_discount_1 numeric(13,2),
    percent_discount_2 numeric(13,2),
    percent_discount_3 numeric(13,2),
    percent_discount_4 numeric(13,2),
    percent_discount_5 numeric(13,2),
    additional_discount numeric(13,2),
    item_amount numeric(13,2),
    dm_amount numeric(13,2),
    dm_vat numeric(13,2),
    dm_qty numeric(13,2),
    dm_cost numeric(13,2),
    discount_amount numeric(13,2),
    item_discount_amount numeric(13,2),
    doc_type character varying(20),
    pick_amount numeric(13,2),
    pick_qty numeric(13,2),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint
);


--
-- Name: damage_memos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.damage_memos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: damage_memos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.damage_memos_id_seq OWNED BY public.damage_memos.id;


--
-- Name: deduction_natures; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.deduction_natures (
    id integer NOT NULL,
    code character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: delivery_entries; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.delivery_entries (
    id bigint NOT NULL,
    legacy_entry_id integer,
    vendor_id bigint,
    legacy_vendor_id integer,
    user_id character varying(30),
    receiving_no character varying(255),
    delivery_status character varying(20),
    term_code character varying(30),
    is_prepaid character varying(1),
    delivery_date date,
    trans_date date,
    due_date date,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: delivery_entries_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.delivery_entries_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: delivery_entries_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.delivery_entries_id_seq OWNED BY public.delivery_entries.id;


--
-- Name: delivery_infos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.delivery_infos (
    id bigint NOT NULL,
    legacy_info_id integer,
    delivery_entry_id bigint,
    legacy_entry_id integer,
    vendor_id bigint,
    legacy_vendor_id integer,
    company_id bigint,
    legacy_company_id integer,
    invoice_no character varying(255),
    term_code character varying(30),
    is_paid character varying(1),
    is_prepaid character varying(1),
    date_paid date,
    invoice_date date,
    due_date date,
    amount numeric(15,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: delivery_infos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.delivery_infos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: delivery_infos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.delivery_infos_id_seq OWNED BY public.delivery_infos.id;


--
-- Name: departments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.departments (
    id bigint NOT NULL,
    name character varying(25),
    tag public.tag_kind,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: departments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.departments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: departments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.departments_id_seq OWNED BY public.departments.id;


--
-- Name: depository_accounts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.depository_accounts (
    id bigint NOT NULL,
    bank character varying(20),
    account_number character varying(30),
    account_name character varying(50),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: depository_accounts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.depository_accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: depository_accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.depository_accounts_id_seq OWNED BY public.depository_accounts.id;


--
-- Name: discount_tags; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.discount_tags (
    id bigint NOT NULL,
    name character varying(20) NOT NULL,
    display_order smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    code character varying(10) NOT NULL
);


--
-- Name: discount_tags_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.discount_tags_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: discount_tags_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.discount_tags_id_seq OWNED BY public.discount_tags.id;


--
-- Name: discounts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.discounts (
    id bigint NOT NULL,
    code character varying(2) NOT NULL,
    name character varying(20),
    amount numeric(13,2),
    max_amount numeric(13,2),
    max_sales numeric(13,2),
    before_amount boolean,
    before_vat boolean,
    type character varying(1),
    item_type smallint,
    taxable boolean,
    tag public.tag_kind,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: discounts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.discounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: discounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.discounts_id_seq OWNED BY public.discounts.id;


--
-- Name: dispatch_clearing_credit_notes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dispatch_clearing_credit_notes (
    id bigint NOT NULL,
    dispatch_clearing_item_id bigint NOT NULL,
    credit_note_id bigint NOT NULL,
    amount numeric(13,2) NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: dispatch_clearing_credit_notes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.dispatch_clearing_credit_notes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dispatch_clearing_credit_notes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.dispatch_clearing_credit_notes_id_seq OWNED BY public.dispatch_clearing_credit_notes.id;


--
-- Name: dispatch_clearing_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dispatch_clearing_items (
    id bigint NOT NULL,
    dispatch_clearing_id bigint NOT NULL,
    si_number integer NOT NULL,
    customer_code character varying(15),
    company character varying(50),
    ar_type character varying(1),
    gross_amount numeric(13,2),
    cash_amount numeric(13,2),
    cm_amount numeric(13,2),
    check_amount numeric(13,2),
    cn_amount numeric(13,2),
    unassigned_amount numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: dispatch_clearing_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.dispatch_clearing_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dispatch_clearing_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.dispatch_clearing_items_id_seq OWNED BY public.dispatch_clearing_items.id;


--
-- Name: dispatch_clearings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dispatch_clearings (
    id bigint NOT NULL,
    doc_date date,
    delivery_date date,
    location public.location_kind,
    wrr_doc integer,
    rs_doc integer,
    charge_doc integer,
    amount_wrr numeric(13,2),
    amount_rs numeric(13,2),
    amount_ar numeric(13,2),
    amount_rcm numeric(13,2),
    check_count smallint,
    rs_check numeric(13,2),
    rs_cash numeric(13,2),
    amount_check numeric(13,2),
    amount_cash numeric(13,2),
    amount_cm numeric(13,2),
    amount_cn numeric(13,2),
    ar_count smallint,
    forced_ar_count smallint,
    unused_check_count smallint,
    offset_cash numeric(13,2),
    offset_check numeric(13,2),
    offset_total numeric(13,2),
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    posted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    posted_by_id bigint,
    team_lead_id bigint,
    team_lead_name character varying(50)
);


--
-- Name: dispatch_clearings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.dispatch_clearings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dispatch_clearings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.dispatch_clearings_id_seq OWNED BY public.dispatch_clearings.id;


--
-- Name: doc_statuses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.doc_statuses (
    id bigint NOT NULL,
    name character varying(20) NOT NULL,
    display_order smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: doc_statuses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.doc_statuses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: doc_statuses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.doc_statuses_id_seq OWNED BY public.doc_statuses.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection text NOT NULL,
    queue text NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: invoice_terms; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.invoice_terms (
    id bigint NOT NULL,
    term_code character varying(30),
    term_desc character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: invoice_terms_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.invoice_terms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: invoice_terms_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.invoice_terms_id_seq OWNED BY public.invoice_terms.id;


--
-- Name: item_histories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.item_histories (
    id bigint NOT NULL,
    control_no numeric(13,0),
    item_id bigint,
    transaction_date date,
    transaction_time integer,
    transaction_status character varying(15),
    transaction_description character varying(100),
    doc_no integer,
    doc_date date,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    sign character varying(1),
    begin_inventory numeric(13,2),
    end_inventory numeric(13,2),
    location_1 character varying(20),
    location_2 character varying(20),
    item_cost numeric(13,2),
    item_price numeric(13,2),
    amount numeric(13,2),
    balance numeric(13,2),
    cost numeric(13,2),
    source_type character varying(255),
    source_id bigint,
    source_line_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    movement_type_id bigint,
    created_by_id bigint,
    posted_by_id bigint
);


--
-- Name: item_histories_control_no_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.item_histories_control_no_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: item_histories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.item_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: item_histories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.item_histories_id_seq OWNED BY public.item_histories.id;


--
-- Name: item_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.item_types (
    id bigint NOT NULL,
    code character varying(1) NOT NULL,
    name character varying(50) NOT NULL,
    display_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: item_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.item_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: item_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.item_types_id_seq OWNED BY public.item_types.id;


--
-- Name: items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.items (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    alt_code character varying(15),
    description character varying(50),
    short_description character varying(35),
    department_id bigint,
    classification_id bigint,
    category_id bigint,
    sub_category_id bigint,
    lookup_code character varying(12),
    color character varying(3),
    size character varying(3),
    type public.item_type_kind,
    form character varying(1),
    volume numeric(11,2),
    volume_uom public.volume_uom_kind,
    weight numeric(11,2),
    weight_uom public.weight_uom_kind,
    piece_barcode character varying(15),
    piece_price_1 numeric(13,2),
    piece_price_2 numeric(13,2),
    piece_price_3 numeric(13,2),
    piece_price_4 numeric(13,2),
    piece_price_5 numeric(13,2),
    piece_price_6 numeric(13,2),
    piece_price_7 numeric(13,2),
    case_barcode character varying(15),
    case_conversion numeric(13,2),
    case_price_1 numeric(13,2),
    case_price_2 numeric(13,2),
    case_price_3 numeric(13,2),
    case_price_4 numeric(13,2),
    case_price_5 numeric(13,2),
    case_price_6 numeric(13,2),
    case_price_7 numeric(13,2),
    whole_barcode character varying(15),
    whole_conversion numeric(13,2),
    whole_price_1 numeric(13,2),
    whole_price_2 numeric(13,2),
    whole_price_3 numeric(13,2),
    whole_price_4 numeric(13,2),
    whole_price_5 numeric(13,2),
    whole_price_6 numeric(13,2),
    whole_price_7 numeric(13,2),
    price_conversion_9 numeric(7,2),
    price_10 numeric(13,2),
    price_10_uom public.uom_kind,
    price_conversion_10 numeric(7,2),
    supplier_id bigint,
    order_minimum numeric(8,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    supplier_cost numeric(13,2),
    cost_discount numeric(13,2),
    cost_add numeric(13,2),
    cost_net numeric(13,2),
    unit_supplier_cost numeric(13,2),
    unit_cost_discount numeric(13,2),
    unit_cost_add numeric(13,2),
    unit_cost_net numeric(13,2),
    taxable boolean DEFAULT false NOT NULL,
    markup_1 numeric(13,2),
    markup_2 numeric(13,2),
    markup_3 numeric(13,2),
    markup_4 numeric(13,2),
    markup_5 numeric(13,2),
    markup_6 numeric(13,2),
    markup_7 numeric(13,2),
    markup_8 numeric(13,2),
    markup_9 numeric(13,2),
    markup_10 numeric(13,2),
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_amount numeric(13,2),
    addon_1 numeric(13,2),
    addon_2 numeric(13,2),
    addon_3 numeric(13,2),
    addon_4 numeric(13,2),
    addon_5 numeric(13,2),
    addon_amount numeric(13,2),
    stock_selling_area numeric(13,2),
    stock_stockroom numeric(13,2),
    stock_bin numeric(13,2),
    stock_bad_order numeric(13,2),
    stock_book numeric(13,2),
    stock_reorder_point numeric(13,2),
    stock_limit numeric(13,2),
    stock_on_order numeric(13,2),
    inactive boolean DEFAULT false NOT NULL,
    track_inventory boolean DEFAULT false NOT NULL,
    with_alias boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    senior_discount boolean DEFAULT false NOT NULL,
    multi_supplier boolean DEFAULT false NOT NULL,
    tag public.tag_kind,
    created_by bigint,
    updated_by bigint,
    last_delivered_at timestamp(0) without time zone,
    last_sold_at timestamp(0) without time zone,
    last_inventory_at timestamp(0) without time zone,
    last_adjusted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    last_delivered_by_id bigint,
    last_sold_by_id bigint,
    last_inventory_by_id bigint,
    last_adjusted_by_id bigint
);


--
-- Name: items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.items_id_seq OWNED BY public.items.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


--
-- Name: jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: journal_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.journal_lines (
    id bigint NOT NULL,
    journal_id bigint,
    legacy_journal_no bigint,
    account_code character varying(30),
    account_description character varying(255),
    particulars text,
    debit numeric(15,2),
    credit numeric(15,2),
    balance numeric(15,2),
    legacy_dummy bigint,
    date date,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: journal_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.journal_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journal_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.journal_lines_id_seq OWNED BY public.journal_lines.id;


--
-- Name: journals; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.journals (
    id bigint NOT NULL,
    legacy_journal_no bigint,
    date date,
    "time" time(0) without time zone,
    posted_by character varying(255),
    particulars text,
    transaction_type character varying(30),
    voucher_id bigint,
    source character varying(20),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: journals_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.journals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: journals_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.journals_id_seq OWNED BY public.journals.id;


--
-- Name: location_transfer_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.location_transfer_items (
    id bigint NOT NULL,
    location_transfer_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    unit_price numeric(13,2),
    item_price numeric(13,2),
    unit_cost numeric(13,2),
    item_cost numeric(13,2),
    vat numeric(13,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    price_level smallint,
    secondary_qty numeric(13,2),
    price_1 numeric(13,2),
    price_2 numeric(13,2),
    price_3 numeric(13,2),
    price_4 numeric(13,2),
    price_5 numeric(13,2),
    price_6 numeric(13,2),
    price_7 numeric(13,2),
    price_8 numeric(13,2),
    price_9 numeric(13,2),
    price_10 numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: location_transfer_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.location_transfer_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: location_transfer_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.location_transfer_items_id_seq OWNED BY public.location_transfer_items.id;


--
-- Name: location_transfers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.location_transfers (
    id bigint NOT NULL,
    doc_date date,
    from_location public.location_kind,
    to_location public.location_kind,
    ref_no character varying(20),
    ref_date date,
    price_level smallint,
    doc_amount numeric(13,2),
    doc_vat numeric(13,2),
    doc_qty numeric(13,2),
    doc_type character varying(10),
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint
);


--
-- Name: location_transfers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.location_transfers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: location_transfers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.location_transfers_id_seq OWNED BY public.location_transfers.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: misc_stock_in_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.misc_stock_in_items (
    id bigint NOT NULL,
    misc_stock_in_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    unit_price numeric(13,2),
    item_price numeric(13,2),
    unit_cost numeric(13,2),
    item_cost numeric(13,2),
    vat numeric(13,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    to_qty numeric(13,2),
    location public.location_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: misc_stock_in_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.misc_stock_in_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: misc_stock_in_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.misc_stock_in_items_id_seq OWNED BY public.misc_stock_in_items.id;


--
-- Name: misc_stock_ins; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.misc_stock_ins (
    id bigint NOT NULL,
    doc_date date,
    transfer_out_no integer,
    transfer_out_date date,
    ref_no character varying(20),
    ref_date date,
    location public.location_kind,
    branch_location character varying(20),
    doc_price numeric(13,2),
    doc_price_vat numeric(13,2),
    doc_qty numeric(13,2),
    doc_cost numeric(13,2),
    doc_cost_vat numeric(13,2),
    price_level smallint,
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    sent_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    sent_by_id bigint,
    branch_id bigint,
    supplier_id bigint
);


--
-- Name: misc_stock_ins_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.misc_stock_ins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: misc_stock_ins_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.misc_stock_ins_id_seq OWNED BY public.misc_stock_ins.id;


--
-- Name: misc_stock_out_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.misc_stock_out_items (
    id bigint NOT NULL,
    misc_stock_out_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    unit_price numeric(13,2),
    item_price numeric(13,2),
    unit_cost numeric(13,2),
    item_cost numeric(13,2),
    vat numeric(13,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    location public.location_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: misc_stock_out_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.misc_stock_out_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: misc_stock_out_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.misc_stock_out_items_id_seq OWNED BY public.misc_stock_out_items.id;


--
-- Name: misc_stock_outs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.misc_stock_outs (
    id bigint NOT NULL,
    doc_date date,
    ref_no character varying(20),
    ref_date date,
    location public.location_kind,
    branch_location character varying(20),
    doc_price numeric(13,2),
    doc_price_vat numeric(13,2),
    doc_qty numeric(13,2),
    doc_cost numeric(13,2),
    doc_cost_vat numeric(13,2),
    price_level smallint,
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    sent_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    sent_by_id bigint,
    branch_id bigint
);


--
-- Name: misc_stock_outs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.misc_stock_outs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: misc_stock_outs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.misc_stock_outs_id_seq OWNED BY public.misc_stock_outs.id;


--
-- Name: modules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.modules (
    id bigint NOT NULL,
    group_number integer NOT NULL,
    code_number integer NOT NULL,
    name character varying(50),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: modules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.modules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: modules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.modules_id_seq OWNED BY public.modules.id;


--
-- Name: movement_types; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.movement_types (
    id bigint NOT NULL,
    code character varying(10) NOT NULL,
    name character varying(40) NOT NULL,
    default_sign character varying(1),
    display_order smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: movement_types_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.movement_types_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: movement_types_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.movement_types_id_seq OWNED BY public.movement_types.id;


--
-- Name: number_counters; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.number_counters (
    id bigint NOT NULL,
    key character varying(255) NOT NULL,
    prefix character varying(20),
    current_value bigint DEFAULT '0'::bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: number_counters_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.number_counters_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: number_counters_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.number_counters_id_seq OWNED BY public.number_counters.id;


--
-- Name: order_slip_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.order_slip_items (
    id bigint NOT NULL,
    order_slip_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    discount_code smallint,
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_additional numeric(13,2),
    discount_amount numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    os_qty numeric(13,2),
    os_conversion numeric(7,2),
    return_qty numeric(13,2),
    return_conversion numeric(7,2),
    scan_qty numeric(13,2),
    scan_conversion numeric(7,2),
    supplier_cost numeric(13,2),
    item_type character varying(1),
    taxable boolean,
    with_serial boolean,
    with_expiry boolean,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    location public.location_kind,
    tag public.tag_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint,
    salesman_id bigint,
    is_processed boolean
);


--
-- Name: order_slip_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.order_slip_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: order_slip_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.order_slip_items_id_seq OWNED BY public.order_slip_items.id;


--
-- Name: order_slips; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.order_slips (
    id bigint NOT NULL,
    os_date date,
    delivery_date date,
    ref_no character varying(15),
    ref_date date,
    location public.location_kind,
    customer_id bigint,
    company character varying(50),
    vehicle character varying(15),
    vehicle_description character varying(30),
    terms numeric(8,2),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2),
    discount_code smallint,
    item_amount numeric(13,2),
    os_amount numeric(13,2),
    os_vat numeric(13,2),
    os_qty numeric(13,2),
    os_cost numeric(13,2),
    pay_amount numeric(13,2),
    balance numeric(13,2),
    return_amount numeric(13,2),
    return_cost numeric(13,2),
    item_discount_amount numeric(13,2),
    pay_type public.pay_type_kind,
    scan_tag boolean,
    van_delivery_doc integer,
    volume numeric(7,2),
    volume_uom public.volume_uom_kind,
    weight numeric(7,2),
    weight_uom public.weight_uom_kind,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    salesman_id bigint,
    customer_group_id bigint,
    submission_key character varying(64)
);


--
-- Name: order_slips_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.order_slips_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: order_slips_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.order_slips_id_seq OWNED BY public.order_slips.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: pay_statuses; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pay_statuses (
    id bigint NOT NULL,
    name character varying(20) NOT NULL,
    display_order smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: pay_statuses_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pay_statuses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: pay_statuses_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pay_statuses_id_seq OWNED BY public.pay_statuses.id;


--
-- Name: payees; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payees (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    is_vendor character varying(1),
    vendor_id bigint,
    legacy_vendor_id integer,
    address character varying(255),
    phone_1 character varying(50),
    phone_2 character varying(50),
    email character varying(255),
    location character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: payees_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payees_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payees_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payees_id_seq OWNED BY public.payees.id;


--
-- Name: payment_remittance_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payment_remittance_items (
    id bigint NOT NULL,
    payment_remittance_id bigint NOT NULL,
    line_number integer NOT NULL,
    pr_date date,
    payment_type character varying(10),
    payment_code character varying(8),
    si_number numeric(11,0),
    amount numeric(13,2),
    ref_no character varying(10),
    bank character varying(50),
    account_no character varying(20),
    account_name character varying(50),
    check_no character varying(20),
    check_date date,
    entry_date date,
    customer_code character varying(15),
    company character varying(50),
    deposit_doc_no integer,
    deposit_date date,
    deposit_account character varying(20),
    deposit_tag boolean DEFAULT false NOT NULL,
    deposit_remarks character varying(20),
    denom_1000 integer,
    denom_500 integer,
    denom_200 integer,
    denom_100 integer,
    denom_50 integer,
    denom_20 integer,
    denom_coins numeric(13,2),
    payment_1 numeric(13,2),
    payment_2 numeric(13,2),
    payment_3 numeric(13,2),
    payment_4 numeric(13,2),
    payment_5 numeric(13,2),
    payment_count integer,
    return_amount numeric(13,2),
    payment_tag boolean DEFAULT false NOT NULL,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: payment_remittance_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payment_remittance_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_remittance_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payment_remittance_items_id_seq OWNED BY public.payment_remittance_items.id;


--
-- Name: payment_remittances; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.payment_remittances (
    id bigint NOT NULL,
    rs_type character varying(20),
    pr_date date,
    ref_no integer,
    ref_date date,
    arl_no integer,
    arl_date date,
    salesman_name character varying(30),
    ar_manager_code character varying(15),
    ar_manager_name character varying(30),
    pr_amount numeric(13,2),
    cash numeric(13,2),
    cheque numeric(13,2),
    ar_amount numeric(13,2),
    ar_collection numeric(13,2),
    return_amount numeric(13,2),
    transaction_type character varying(10),
    deposit_doc_no integer,
    deposit_tag boolean DEFAULT false NOT NULL,
    deposit_date date,
    deposit_account character varying(20),
    denom_1000 integer,
    denom_500 integer,
    denom_200 integer,
    denom_100 integer,
    denom_50 integer,
    denom_20 integer,
    denom_coins numeric(13,2),
    denom_10 integer,
    denom_5 integer,
    denom_1 integer,
    denom_cents integer,
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    salesman_id bigint
);


--
-- Name: payment_remittances_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.payment_remittances_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: payment_remittances_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.payment_remittances_id_seq OWNED BY public.payment_remittances.id;


--
-- Name: permission_role; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permission_role (
    permission_id bigint NOT NULL,
    role_id bigint NOT NULL
);


--
-- Name: permission_user; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permission_user (
    permission_id bigint NOT NULL,
    user_id bigint NOT NULL,
    granted boolean DEFAULT true NOT NULL
);


--
-- Name: permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permissions (
    id bigint NOT NULL,
    key character varying(100) NOT NULL,
    resource character varying(60) NOT NULL,
    action character varying(30) NOT NULL,
    "group" character varying(30) NOT NULL,
    label character varying(150),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.permissions_id_seq OWNED BY public.permissions.id;


--
-- Name: personal_access_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personal_access_tokens (
    id bigint NOT NULL,
    tokenable_type character varying(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name text NOT NULL,
    token character varying(64) NOT NULL,
    abilities text,
    last_used_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personal_access_tokens_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personal_access_tokens_id_seq OWNED BY public.personal_access_tokens.id;


--
-- Name: physical_inventories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.physical_inventories (
    id bigint NOT NULL,
    doc_date date,
    department integer,
    location public.location_kind,
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    supplier_id bigint
);


--
-- Name: physical_inventories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.physical_inventories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: physical_inventories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.physical_inventories_id_seq OWNED BY public.physical_inventories.id;


--
-- Name: physical_inventory_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.physical_inventory_items (
    id bigint NOT NULL,
    physical_inventory_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    warehouse_uom public.uom_kind,
    warehouse_conversion numeric(7,2),
    system_qty numeric(13,2),
    counted_qty numeric(13,2),
    count_uom public.uom_kind,
    count_conversion numeric(7,2),
    variance numeric(13,2),
    final_count numeric(13,2),
    unit_cost numeric(13,2),
    unit_price numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    deleted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: physical_inventory_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.physical_inventory_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: physical_inventory_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.physical_inventory_items_id_seq OWNED BY public.physical_inventory_items.id;


--
-- Name: picklist_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.picklist_lines (
    id bigint NOT NULL,
    picklist_id bigint NOT NULL,
    order_slip_id bigint,
    customer_code character varying(15),
    company character varying(50),
    invoicing public.invoicing_kind,
    doc_amount numeric(13,2),
    volume numeric(11,2),
    volume_uom public.volume_uom_kind,
    weight numeric(11,2),
    weight_uom public.weight_uom_kind,
    area character varying(30),
    tag public.tag_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    salesman_id bigint,
    is_processed boolean
);


--
-- Name: picklist_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.picklist_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: picklist_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.picklist_lines_id_seq OWNED BY public.picklist_lines.id;


--
-- Name: picklist_scan_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.picklist_scan_items (
    id bigint NOT NULL,
    picklist_id bigint NOT NULL,
    item_id bigint,
    item_description character varying(35),
    ordered_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    scanned_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    uom public.uom_kind,
    conversion numeric(7,2),
    location public.location_kind,
    price numeric(13,2),
    amount numeric(13,2),
    discount_code smallint,
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_additional numeric(13,2),
    sort_order integer,
    tag public.tag_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    salesman_id bigint,
    is_processed boolean
);


--
-- Name: picklist_scan_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.picklist_scan_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: picklist_scan_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.picklist_scan_items_id_seq OWNED BY public.picklist_scan_items.id;


--
-- Name: picklists; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.picklists (
    id bigint NOT NULL,
    picklist_date date,
    delivery_date date,
    picklist_type public.picklist_type_kind NOT NULL,
    invoicing public.invoicing_kind,
    customer_id bigint,
    route_label character varying(50),
    vehicle character varying(15),
    vehicle_description character varying(30),
    picker character varying(35),
    terms numeric(5,2),
    due_date date,
    gross_amount numeric(13,2),
    discount_code smallint DEFAULT '1'::smallint NOT NULL,
    percent_discount_1 numeric(13,2),
    percent_discount_2 numeric(13,2),
    percent_discount_3 numeric(13,2),
    percent_discount_4 numeric(13,2),
    percent_discount_5 numeric(13,2),
    additional_discount numeric(13,2),
    item_amount numeric(13,2),
    si_amount numeric(13,2),
    si_vat numeric(13,2),
    si_qty numeric(13,2),
    si_cost numeric(13,2),
    pay_amount numeric(13,2),
    balance numeric(13,2),
    return_amount numeric(13,2),
    deposit_amount numeric(13,2),
    return_cost numeric(13,2),
    discount_amount numeric(13,2),
    item_discount_amount numeric(13,2),
    pay_type public.pay_type_kind,
    volume numeric(11,2),
    volume_uom public.volume_uom_kind,
    weight numeric(11,2),
    weight_uom public.weight_uom_kind,
    remarks character varying(100),
    scan_tag boolean DEFAULT true,
    created_by bigint,
    updated_by bigint,
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    salesman_id bigint,
    customer_group_id bigint,
    team_lead_id bigint,
    team_lead_name character varying(50)
);


--
-- Name: picklists_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.picklists_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: picklists_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.picklists_id_seq OWNED BY public.picklists.id;


--
-- Name: pickup_authorities; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pickup_authorities (
    id bigint NOT NULL,
    cm_date date,
    si_number integer,
    si_date date,
    si_amount numeric(13,2),
    ref_no character varying(15),
    ref_date date,
    doc_date date,
    customer_id bigint,
    company character varying(50),
    due_date date,
    location public.location_kind,
    doc_type character varying(10),
    volume numeric(13,2),
    uom_volume public.volume_uom_kind,
    weight numeric(13,2),
    uom_weight public.weight_uom_kind,
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    scan_tag boolean,
    remarks character varying(100),
    gross_amount numeric(13,2),
    disc_code smallint,
    pdisc_1 numeric(7,2),
    pdisc_2 numeric(7,2),
    pdisc_3 numeric(7,2),
    pdisc_4 numeric(7,2),
    pdisc_5 numeric(7,2),
    additional_disc numeric(7,2),
    item_amount numeric(13,2),
    cm_amount numeric(13,2),
    cm_vat numeric(13,2),
    cm_qty numeric(13,2),
    cm_cost numeric(13,2),
    disc_amount numeric(13,2),
    item_disc_amount numeric(13,2),
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    salesman_id bigint,
    customer_group_id bigint
);


--
-- Name: pickup_authorities_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pickup_authorities_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: pickup_authorities_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pickup_authorities_id_seq OWNED BY public.pickup_authorities.id;


--
-- Name: pickup_authority_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pickup_authority_items (
    id bigint NOT NULL,
    pickup_authority_id bigint NOT NULL,
    cm_date date,
    si_number numeric(11,0),
    si_date date,
    customer_code character varying(15),
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    disc_code smallint,
    disc_1 numeric(7,2),
    disc_2 numeric(7,2),
    disc_3 numeric(7,2),
    disc_4 numeric(7,2),
    disc_5 numeric(7,2),
    disc_amount numeric(13,2),
    disc_total numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    si_qty numeric(13,2),
    si_conversion numeric(7,2),
    ret_type character varying(20),
    location public.location_kind,
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    scan_qty numeric(13,2),
    scan_conversion numeric(7,2),
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    si_rec_no integer,
    volume numeric(13,2),
    uom_volume public.volume_uom_kind,
    weight numeric(13,2),
    uom_weight public.weight_uom_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: pickup_authority_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pickup_authority_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: pickup_authority_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pickup_authority_items_id_seq OWNED BY public.pickup_authority_items.id;


--
-- Name: principals; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.principals (
    id bigint NOT NULL,
    principal_code character varying(20),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: principals_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.principals_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: principals_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.principals_id_seq OWNED BY public.principals.id;


--
-- Name: programs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.programs (
    id bigint NOT NULL,
    program_code character varying(40),
    site_code character varying(20),
    description character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: programs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.programs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: programs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.programs_id_seq OWNED BY public.programs.id;


--
-- Name: purchase_order_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.purchase_order_items (
    id bigint NOT NULL,
    purchase_order_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    po_unit_cost numeric(13,2),
    po_item_cost numeric(13,2),
    add_amount numeric(13,2),
    vat numeric(13,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    rr_qty numeric(13,2),
    special_order numeric(13,2),
    stocks numeric(13,2),
    stocks_stockroom numeric(13,2),
    stocks_selling_area numeric(13,2),
    stocks_bin numeric(13,2),
    supplier_cost numeric(13,2),
    unit_supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: purchase_order_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.purchase_order_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchase_order_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.purchase_order_items_id_seq OWNED BY public.purchase_order_items.id;


--
-- Name: purchase_orders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.purchase_orders (
    id bigint NOT NULL,
    doc_date date,
    ref_no character varying(15),
    ref_date date,
    location public.location_kind,
    payment_terms character varying(10),
    remarks character varying(100),
    supplier_id bigint,
    delivery_date date,
    cancel_date date,
    terms numeric(5,1),
    po_amount numeric(13,2),
    po_vat numeric(13,2),
    po_qty numeric(13,2),
    rr_no integer,
    rr_date date,
    rr_amount numeric(13,2),
    rr_qty numeric(13,2),
    item_amount numeric(13,2),
    item_add_amount numeric(13,2),
    created_by bigint,
    updated_by bigint,
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    branch_id bigint
);


--
-- Name: purchase_orders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.purchase_orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: purchase_orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.purchase_orders_id_seq OWNED BY public.purchase_orders.id;


--
-- Name: return_credit_notes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.return_credit_notes (
    id bigint NOT NULL,
    doc_date date,
    customer_id bigint,
    company character varying(50),
    amount numeric(13,2),
    remarks character varying(100),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    si_number numeric(11,0),
    vatable_amount numeric(13,2),
    credit_amount numeric(13,2),
    ref_doc integer,
    ref_type character varying(4),
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    doc_status_id bigint,
    pay_status_id bigint
);


--
-- Name: return_credit_notes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.return_credit_notes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: return_credit_notes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.return_credit_notes_id_seq OWNED BY public.return_credit_notes.id;


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id bigint NOT NULL,
    code character varying(40) NOT NULL,
    name character varying(100) NOT NULL,
    is_superadmin boolean DEFAULT false NOT NULL,
    display_order smallint DEFAULT '0'::smallint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;


--
-- Name: rounding_rules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rounding_rules (
    id bigint NOT NULL,
    range_from numeric(3,2),
    range_to numeric(3,2),
    value numeric(7,2),
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: rounding_rules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.rounding_rules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: rounding_rules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.rounding_rules_id_seq OWNED BY public.rounding_rules.id;


--
-- Name: routes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.routes (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    name character varying(30),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: routes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.routes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: routes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.routes_id_seq OWNED BY public.routes.id;


--
-- Name: sales_invoice_archives; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sales_invoice_archives (
    id bigint NOT NULL,
    legacy_doc_no integer,
    doc_date date,
    si_date date,
    si_number integer,
    del_date date,
    os_no integer,
    os_date date,
    cr_no integer,
    cr_date date,
    ref_no character varying(255),
    ref_date date,
    ref_type character varying(4),
    location public.location_kind,
    customer_id bigint,
    company character varying(50),
    vehicle character varying(15),
    vehicle_description character varying(30),
    terms character varying(20),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2),
    disc_code smallint,
    pdisc_1 numeric(7,2),
    pdisc_2 numeric(7,2),
    pdisc_3 numeric(7,2),
    pdisc_4 numeric(7,2),
    pdisc_5 numeric(7,2),
    additional_disc numeric(7,2),
    item_amount numeric(13,2),
    si_amount numeric(13,2),
    si_vat numeric(13,2),
    si_qty numeric(13,2),
    si_cost numeric(13,2),
    pay_amount numeric(13,2),
    balance numeric(13,2),
    ret_amount numeric(13,2),
    dep_amount numeric(13,2),
    ret_cost numeric(13,2),
    disc_amount numeric(13,2),
    item_disc_amount numeric(13,2),
    pay_type public.pay_type_kind,
    pay_type_amount numeric(13,2),
    pay_ref_no character varying(20),
    pay_ref_date date,
    pay_reference character varying(50),
    t6_doc integer,
    volume numeric(13,2),
    uom_volume public.volume_uom_kind,
    weight numeric(13,2),
    uom_weight public.weight_uom_kind,
    com_self boolean DEFAULT false NOT NULL,
    created_by bigint,
    updated_by bigint,
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    ar_doc_no character varying(30),
    ar_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    discount_tag_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    ar_user_id bigint,
    salesman_id bigint,
    customer_group_id bigint
);


--
-- Name: sales_invoice_archives_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sales_invoice_archives_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sales_invoice_archives_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sales_invoice_archives_id_seq OWNED BY public.sales_invoice_archives.id;


--
-- Name: sales_invoice_item_extensions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sales_invoice_item_extensions (
    id bigint NOT NULL,
    legacy_rec_no integer,
    sales_invoice_item_id bigint,
    doc_no integer,
    si_date date,
    customer_code character varying(15),
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    disc_code smallint,
    disc_1 numeric(7,2),
    disc_2 numeric(7,2),
    disc_3 numeric(7,2),
    disc_4 numeric(7,2),
    disc_5 numeric(7,2),
    disc_amount numeric(13,2),
    disc_total numeric(13,2),
    disc_str character varying(20),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    os_qty numeric(13,2),
    os_conversion numeric(7,2),
    ret_qty numeric(13,2),
    ret_conversion numeric(7,2),
    scan_qty numeric(13,2),
    scan_conversion numeric(7,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    location public.location_kind,
    s_code character varying(15),
    s_desc character varying(30),
    transaction_type public.transaction_type_kind,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    discount_tag_id bigint,
    supplier_id bigint
);


--
-- Name: sales_invoice_item_extensions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sales_invoice_item_extensions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sales_invoice_item_extensions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sales_invoice_item_extensions_id_seq OWNED BY public.sales_invoice_item_extensions.id;


--
-- Name: sales_invoice_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sales_invoice_items (
    id bigint NOT NULL,
    sales_invoice_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    discount_code smallint,
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_additional numeric(13,2),
    discount_amount numeric(13,2),
    discount_string character varying(20),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    os_qty numeric(13,2),
    os_conversion numeric(7,2),
    return_qty numeric(13,2),
    return_conversion numeric(7,2),
    scan_qty numeric(13,2),
    scan_conversion numeric(7,2),
    supplier_cost numeric(13,2),
    item_type character varying(1),
    taxable boolean,
    with_serial boolean,
    with_expiry boolean,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    location public.location_kind,
    transaction_type public.transaction_type_kind,
    tag public.tag_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    discount_tag_id bigint,
    supplier_id bigint,
    salesman_id bigint,
    is_processed boolean
);


--
-- Name: sales_invoice_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sales_invoice_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sales_invoice_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sales_invoice_items_id_seq OWNED BY public.sales_invoice_items.id;


--
-- Name: sales_invoices; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sales_invoices (
    id bigint NOT NULL,
    doc_date date,
    si_number numeric(11,0),
    si_date date,
    delivery_date date,
    os_number numeric(11,0),
    os_date date,
    cr_number numeric(11,0),
    cr_date date,
    ref_no character varying(255),
    ref_date date,
    ref_type smallint,
    location public.location_kind,
    customer_id bigint,
    company character varying(50),
    vehicle character varying(15),
    vehicle_description character varying(30),
    terms numeric(8,2),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2),
    discount_code smallint,
    percent_discount_1 numeric(13,2),
    percent_discount_2 numeric(13,2),
    percent_discount_3 numeric(13,2),
    percent_discount_4 numeric(13,2),
    percent_discount_5 numeric(13,2),
    additional_discount numeric(13,2),
    item_amount numeric(13,2),
    si_amount numeric(13,2),
    si_vat numeric(13,2),
    si_qty numeric(13,2),
    si_cost numeric(13,2),
    pay_amount numeric(13,2),
    balance numeric(13,2),
    return_amount numeric(13,2),
    deposit_amount numeric(13,2),
    return_cost numeric(13,2),
    discount_amount numeric(13,2),
    item_discount_amount numeric(13,2),
    pay_type public.pay_type_kind,
    pay_type_amount numeric(13,2),
    pay_ref_no character varying(20),
    pay_ref_date date,
    pay_reference character varying(30),
    van_delivery_doc integer,
    volume numeric(7,2),
    volume_uom public.volume_uom_kind,
    weight numeric(7,2),
    weight_uom public.weight_uom_kind,
    company_id_legacy smallint,
    ar_do character varying(15),
    ar_code character varying(15),
    ar_user_id bigint,
    ar_at timestamp(0) without time zone,
    scan_tag boolean,
    tsix_type character varying(2),
    picker character varying(35),
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    discount_tag_id bigint,
    salesman_id bigint,
    customer_group_id bigint
);


--
-- Name: sales_invoices_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sales_invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sales_invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sales_invoices_id_seq OWNED BY public.sales_invoices.id;


--
-- Name: salesman_groups; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.salesman_groups (
    id bigint NOT NULL,
    code character varying(25) NOT NULL,
    name character varying(25) NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: salesman_groups_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.salesman_groups_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: salesman_groups_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.salesman_groups_id_seq OWNED BY public.salesman_groups.id;


--
-- Name: salesman_phones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.salesman_phones (
    id bigint NOT NULL,
    salesman_id bigint NOT NULL,
    phone character varying(20) NOT NULL,
    label character varying(40),
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: salesman_phones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.salesman_phones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: salesman_phones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.salesman_phones_id_seq OWNED BY public.salesman_phones.id;


--
-- Name: salesmen; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.salesmen (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    name character varying(30),
    type character varying(4),
    price_level smallint,
    nature character varying(20),
    salesman_group_id bigint,
    commission numeric(8,2),
    quota numeric(8,2),
    is_active boolean DEFAULT true NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: salesmen_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.salesmen_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: salesmen_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.salesmen_id_seq OWNED BY public.salesmen.id;


--
-- Name: scan_invoice_outstandings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.scan_invoice_outstandings (
    id bigint NOT NULL,
    source_table character varying(10),
    legacy_doc_no integer,
    doc_no integer,
    si_date date,
    customer_code character varying(15),
    line_number integer,
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    disc_code smallint,
    disc_1 numeric(7,2),
    disc_2 numeric(7,2),
    disc_3 numeric(7,2),
    disc_4 numeric(7,2),
    disc_5 numeric(7,2),
    disc_amount numeric(13,2),
    disc_total numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    os_qty numeric(13,2),
    os_conversion numeric(7,2),
    ret_qty numeric(13,2),
    ret_conversion numeric(7,2),
    scan_qty numeric(13,2),
    scan_conversion numeric(7,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    location public.location_kind,
    transaction_type public.transaction_type_kind,
    weight numeric(13,2),
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    t6_doc integer,
    doc_type character varying(4),
    list_tag character varying(1),
    scanned_qty numeric(13,2),
    stat character varying(1),
    disc_str character varying(20),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    discount_tag_id bigint,
    supplier_id bigint,
    salesman_id bigint
);


--
-- Name: scan_invoice_outstandings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.scan_invoice_outstandings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: scan_invoice_outstandings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.scan_invoice_outstandings_id_seq OWNED BY public.scan_invoice_outstandings.id;


--
-- Name: scan_invoice_pending_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.scan_invoice_pending_items (
    id bigint NOT NULL,
    legacy_doc_no integer,
    t6_doc integer,
    doc_type character varying(4),
    doc_no integer,
    customer_id bigint,
    company character varying(50),
    volume numeric(13,2),
    uom_volume public.volume_uom_kind,
    weight numeric(13,2),
    uom_weight public.weight_uom_kind,
    doc_amount numeric(13,2),
    scan_tag boolean,
    tag public.tag_kind,
    area character varying(30),
    route smallint,
    stat character varying(1),
    os_date date,
    del_date date,
    si_number integer,
    si_date date,
    ref_no character varying(15),
    ref_date date,
    location public.location_kind,
    vehicle character varying(15),
    vehicle_description character varying(30),
    terms character varying(20),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2),
    disc_code smallint,
    pdisc_1 numeric(7,2),
    pdisc_2 numeric(7,2),
    pdisc_3 numeric(7,2),
    pdisc_4 numeric(7,2),
    pdisc_5 numeric(7,2),
    additional_disc numeric(7,2),
    item_amount numeric(13,2),
    os_amount numeric(13,2),
    os_vat numeric(13,2),
    os_qty numeric(13,2),
    os_cost numeric(13,2),
    pay_amount numeric(13,2),
    balance numeric(13,2),
    ret_amount numeric(13,2),
    ret_cost numeric(13,2),
    disc_amount numeric(13,2),
    item_disc_amount numeric(13,2),
    pay_type public.pay_type_kind,
    print_type smallint,
    invoicing public.invoicing_kind,
    line_number integer,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    created_by bigint,
    legacy_created_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    salesman_id bigint,
    customer_group_id bigint
);


--
-- Name: scan_invoice_pending_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.scan_invoice_pending_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: scan_invoice_pending_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.scan_invoice_pending_items_id_seq OWNED BY public.scan_invoice_pending_items.id;


--
-- Name: scan_invoice_return_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.scan_invoice_return_items (
    id bigint NOT NULL,
    scan_invoice_return_id bigint NOT NULL,
    cm_date date,
    si_number numeric(11,0),
    si_date date,
    customer_code character varying(15),
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    disc_code smallint,
    disc_1 numeric(7,2),
    disc_2 numeric(7,2),
    disc_3 numeric(7,2),
    disc_4 numeric(7,2),
    disc_5 numeric(7,2),
    disc_amount numeric(13,2),
    disc_total numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    si_qty numeric(13,2),
    si_conversion numeric(7,2),
    ret_type character varying(10),
    location public.location_kind,
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    si_rec_no integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: scan_invoice_return_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.scan_invoice_return_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: scan_invoice_return_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.scan_invoice_return_items_id_seq OWNED BY public.scan_invoice_return_items.id;


--
-- Name: scan_invoice_returns; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.scan_invoice_returns (
    id bigint NOT NULL,
    cm_date date,
    si_number integer,
    si_date date,
    si_amount numeric(13,2),
    ref_no character varying(15),
    ref_date date,
    doc_date date,
    customer_id bigint,
    company character varying(50),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2),
    disc_code smallint,
    pdisc_1 numeric(7,2),
    pdisc_2 numeric(7,2),
    pdisc_3 numeric(7,2),
    pdisc_4 numeric(7,2),
    pdisc_5 numeric(7,2),
    additional_disc numeric(7,2),
    item_amount numeric(13,2),
    cm_amount numeric(13,2),
    cm_vat numeric(13,2),
    cm_qty numeric(13,2),
    cm_cost numeric(13,2),
    disc_amount numeric(13,2),
    item_disc_amount numeric(13,2),
    location public.location_kind,
    doc_type character varying(20),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    scan_tag boolean,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    salesman_id bigint,
    customer_group_id bigint
);


--
-- Name: scan_invoice_returns_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.scan_invoice_returns_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: scan_invoice_returns_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.scan_invoice_returns_id_seq OWNED BY public.scan_invoice_returns.id;


--
-- Name: servicing_order_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.servicing_order_lines (
    id bigint NOT NULL,
    servicing_order_id bigint NOT NULL,
    line_number integer NOT NULL,
    dm_date date,
    rr_no integer,
    rr_date date,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom character varying(6),
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    discount_code smallint,
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_additional numeric(13,2),
    discount_amount numeric(13,2),
    service_code smallint,
    service_percent numeric(13,2),
    service_additional numeric(13,2),
    service_amount numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    rr_qty numeric(13,2),
    rr_conversion numeric(13,2),
    return_type character varying(10),
    location character varying(20),
    supplier_id bigint,
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag character varying(10),
    is_processed boolean DEFAULT false NOT NULL,
    scanned_qty numeric(13,2),
    scan_smancode character varying(15),
    scan_stat character varying(1),
    disc_tag character varying(10),
    disc_str character varying(50),
    sort_order integer DEFAULT 0 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: servicing_order_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.servicing_order_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: servicing_order_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.servicing_order_lines_id_seq OWNED BY public.servicing_order_lines.id;


--
-- Name: servicing_orders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.servicing_orders (
    id bigint NOT NULL,
    source character varying(10) NOT NULL,
    doc_status_id bigint,
    pay_status_id bigint,
    dm_date date,
    rr_no integer,
    rr_date date,
    rr_amount numeric(13,2),
    ref_no character varying(15),
    ref_date date,
    location character varying(20),
    doc_type character varying(20),
    supplier_id bigint,
    supplier_name character varying(50),
    customer_id bigint,
    customer_name character varying(50),
    company character varying(50),
    supplier_hint character varying(50),
    remarks character varying(100),
    gross_amount numeric(13,2),
    discount_code smallint,
    percent_discount_1 numeric(13,2),
    percent_discount_2 numeric(13,2),
    percent_discount_3 numeric(13,2),
    percent_discount_4 numeric(13,2),
    percent_discount_5 numeric(13,2),
    additional_discount numeric(13,2),
    item_amount numeric(13,2),
    dm_amount numeric(13,2),
    dm_vat numeric(13,2),
    dm_qty numeric(13,2),
    dm_cost numeric(13,2),
    discount_amount numeric(13,2),
    item_discount_amount numeric(13,2),
    scan_qty numeric(13,2),
    scan_conversion numeric(7,2),
    scan_tag boolean DEFAULT false NOT NULL,
    price_level smallint,
    posted_at timestamp(0) without time zone,
    posted_by bigint,
    printed_at timestamp(0) without time zone,
    printed_by bigint,
    completed_at timestamp(0) without time zone,
    completed_by bigint,
    cancelled_at timestamp(0) without time zone,
    cancelled_by bigint,
    cancelled_reason character varying(30),
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    picker character varying(35),
    CONSTRAINT servicing_orders_source_check CHECK (((source)::text = ANY ((ARRAY['formal'::character varying, 'scan'::character varying])::text[])))
);


--
-- Name: servicing_orders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.servicing_orders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: servicing_orders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.servicing_orders_id_seq OWNED BY public.servicing_orders.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


--
-- Name: sites; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sites (
    id bigint NOT NULL,
    site_code character varying(20),
    max_sequence_no integer,
    max_sequence_code character varying(40),
    max_credit_no integer,
    max_credit_code character varying(40),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: sites_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sites_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sites_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sites_id_seq OWNED BY public.sites.id;


--
-- Name: sms_bad_order_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sms_bad_order_items (
    id bigint NOT NULL,
    sms_message_id bigint NOT NULL,
    line_number smallint NOT NULL,
    item_id bigint,
    item_code character varying(30) NOT NULL,
    qty numeric(13,2) NOT NULL,
    uom character varying(6) NOT NULL,
    reason_code smallint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: sms_bad_order_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sms_bad_order_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sms_bad_order_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sms_bad_order_items_id_seq OWNED BY public.sms_bad_order_items.id;


--
-- Name: sms_messages; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sms_messages (
    id bigint NOT NULL,
    source character varying(30) NOT NULL,
    external_id character varying(64) NOT NULL,
    sender_phone character varying(20) NOT NULL,
    body text NOT NULL,
    sent_at timestamp(0) without time zone,
    received_at timestamp(0) without time zone NOT NULL,
    dedup_hash character varying(40) NOT NULL,
    status character varying(24) DEFAULT 'PENDING'::character varying NOT NULL,
    error_reason character varying(40),
    trx_type character varying(4),
    salesman_id bigint,
    customer_id bigint,
    order_slip_id bigint,
    processed_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    resolution character varying(12),
    resolution_note character varying(200),
    resolved_at timestamp(0) without time zone,
    resolved_by bigint
);


--
-- Name: sms_messages_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sms_messages_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sms_messages_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sms_messages_id_seq OWNED BY public.sms_messages.id;


--
-- Name: stock_adjustment_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_adjustment_items (
    id bigint NOT NULL,
    stock_adjustment_id bigint NOT NULL,
    line_number integer,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    adjustment_type character varying(20),
    location public.location_kind,
    remarks character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: stock_adjustment_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_adjustment_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_adjustment_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_adjustment_items_id_seq OWNED BY public.stock_adjustment_items.id;


--
-- Name: stock_adjustments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_adjustments (
    id bigint NOT NULL,
    doc_date date,
    ref_no character varying(20),
    ref_date date,
    doc_amount numeric(13,2),
    doc_vat numeric(13,2),
    doc_qty numeric(13,2),
    location public.location_kind,
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint
);


--
-- Name: stock_adjustments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_adjustments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_adjustments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_adjustments_id_seq OWNED BY public.stock_adjustments.id;


--
-- Name: stock_locations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_locations (
    id bigint NOT NULL,
    legacy_item_code character varying(15) NOT NULL,
    legacy_location character varying(20) NOT NULL,
    stocks numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: stock_locations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_locations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_locations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_locations_id_seq OWNED BY public.stock_locations.id;


--
-- Name: stock_receiving_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_receiving_batches (
    id bigint NOT NULL,
    stock_receiving_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(13,2),
    unit_cost numeric(13,2),
    item_cost numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: stock_receiving_batches_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_receiving_batches_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_receiving_batches_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_receiving_batches_id_seq OWNED BY public.stock_receiving_batches.id;


--
-- Name: stock_receiving_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_receiving_items (
    id bigint NOT NULL,
    stock_receiving_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    rr_unit_cost numeric(13,2),
    rr_gross_cost numeric(13,2),
    discount_1 numeric(7,2),
    discount_2 numeric(7,2),
    discount_3 numeric(7,2),
    discount_4 numeric(7,2),
    discount_5 numeric(7,2),
    discount_additional character varying(20),
    rr_item_cost numeric(13,2),
    add_amount numeric(13,2),
    vat numeric(13,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    po_cost numeric(13,2),
    po_qty numeric(13,2),
    po_uom public.uom_kind,
    po_conversion numeric(7,2),
    po_amount numeric(13,2),
    supplier_cost numeric(13,2),
    item_type character varying(1),
    taxable boolean,
    with_serial boolean,
    with_expiry boolean,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    location public.location_kind,
    tag public.tag_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint,
    is_processed boolean,
    scan_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL
);


--
-- Name: stock_receiving_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_receiving_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_receiving_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_receiving_items_id_seq OWNED BY public.stock_receiving_items.id;


--
-- Name: stock_receivings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.stock_receivings (
    id bigint NOT NULL,
    rr_date date,
    po_number integer,
    po_date date,
    po_qty numeric(13,2),
    ref_no character varying(20),
    ref_date date,
    ref_type smallint,
    location public.location_kind,
    supplier_id bigint,
    terms numeric(8,2),
    remarks character varying(100),
    rr_amount numeric(13,2),
    rr_vat numeric(13,2),
    rr_qty numeric(13,2),
    po_amount numeric(13,2),
    pay_amount numeric(13,2),
    return_amount numeric(13,2),
    item_amount numeric(13,2),
    item_add_amount numeric(13,2),
    pay_term character varying(10),
    doc_type character varying(15),
    vat_type smallint,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    scan_started_at timestamp(0) without time zone,
    scan_completed_at timestamp(0) without time zone
);


--
-- Name: stock_receivings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.stock_receivings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: stock_receivings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.stock_receivings_id_seq OWNED BY public.stock_receivings.id;


--
-- Name: sub_categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sub_categories (
    id bigint NOT NULL,
    category_id bigint NOT NULL,
    legacy_code integer NOT NULL,
    name character varying(25) NOT NULL,
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: sub_categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sub_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sub_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sub_categories_id_seq OWNED BY public.sub_categories.id;


--
-- Name: supplier_histories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.supplier_histories (
    id bigint NOT NULL,
    control_no integer,
    supplier_id bigint,
    transaction_date date,
    action character varying(10),
    type character varying(10),
    transaction_type character varying(10),
    doc_no integer,
    ref_no character varying(10),
    ref_date date,
    description character varying(60),
    amount numeric(13,2),
    amount_2 numeric(13,2),
    balance numeric(13,2),
    doc_ref_no character varying(20),
    doc_ref_date date,
    posted_at timestamp(0) without time zone,
    rec_no integer,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    posted_by_id bigint
);


--
-- Name: supplier_histories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.supplier_histories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: supplier_histories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.supplier_histories_id_seq OWNED BY public.supplier_histories.id;


--
-- Name: suppliers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.suppliers (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    name character varying(100),
    address_street character varying(100),
    address_other character varying(100),
    zip_code character varying(10),
    email character varying(100),
    contact_person character varying(60),
    contact_position character varying(30),
    remarks character varying(60),
    phone_1 character varying(30),
    phone_2 character varying(30),
    phone_3 character varying(30),
    terms numeric(8,2),
    discount_4 numeric(8,2),
    discount_5 numeric(8,2),
    discount_6 numeric(8,2),
    discount_7 numeric(8,2),
    min_order numeric(8,2),
    multiplier numeric(8,2),
    visit_frequency numeric(8,2),
    delivery_days numeric(8,2),
    status character varying(10),
    credit_limit numeric(13,2),
    credit_balance numeric(13,2),
    debit_memo numeric(13,2),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: suppliers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.suppliers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: suppliers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.suppliers_id_seq OWNED BY public.suppliers.id;


--
-- Name: team_leaders; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.team_leaders (
    id bigint NOT NULL,
    name character varying(50) NOT NULL,
    code character varying(50),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: team_leaders_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.team_leaders_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: team_leaders_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.team_leaders_id_seq OWNED BY public.team_leaders.id;


--
-- Name: transfer_in_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transfer_in_items (
    id bigint NOT NULL,
    transfer_in_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    unit_price numeric(13,2),
    item_price numeric(13,2),
    unit_cost numeric(13,2),
    item_cost numeric(13,2),
    vat numeric(13,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    to_qty numeric(13,2),
    location public.location_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: transfer_in_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transfer_in_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transfer_in_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transfer_in_items_id_seq OWNED BY public.transfer_in_items.id;


--
-- Name: transfer_ins; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transfer_ins (
    id bigint NOT NULL,
    doc_date date,
    transfer_out_no integer,
    transfer_out_date date,
    ref_no character varying(20),
    ref_date date,
    location public.location_kind,
    branch_location character varying(20),
    doc_price numeric(13,2),
    doc_price_vat numeric(13,2),
    doc_qty numeric(13,2),
    doc_cost numeric(13,2),
    doc_cost_vat numeric(13,2),
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    sent_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    sent_by_id bigint,
    branch_id bigint,
    supplier_id bigint
);


--
-- Name: transfer_ins_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transfer_ins_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transfer_ins_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transfer_ins_id_seq OWNED BY public.transfer_ins.id;


--
-- Name: transfer_out_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transfer_out_items (
    id bigint NOT NULL,
    transfer_out_id bigint NOT NULL,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    unit_price numeric(13,2),
    item_price numeric(13,2),
    unit_cost numeric(13,2),
    item_cost numeric(13,2),
    vat numeric(13,2),
    order_uom public.uom_kind,
    order_conversion numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    tag public.tag_kind,
    is_processed boolean DEFAULT false NOT NULL,
    location public.location_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    supplier_id bigint
);


--
-- Name: transfer_out_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transfer_out_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transfer_out_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transfer_out_items_id_seq OWNED BY public.transfer_out_items.id;


--
-- Name: transfer_outs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.transfer_outs (
    id bigint NOT NULL,
    doc_date date,
    ref_no character varying(20),
    ref_date date,
    location public.location_kind,
    branch_location character varying(20),
    doc_price numeric(13,2),
    doc_price_vat numeric(13,2),
    doc_qty numeric(13,2),
    doc_cost numeric(13,2),
    doc_cost_vat numeric(13,2),
    remarks character varying(100),
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    sent_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    sent_by_id bigint,
    branch_id bigint,
    supplier_id bigint
);


--
-- Name: transfer_outs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.transfer_outs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: transfer_outs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.transfer_outs_id_seq OWNED BY public.transfer_outs.id;


--
-- Name: units_of_measure; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.units_of_measure (
    id bigint NOT NULL,
    code character varying(6) NOT NULL,
    conversion numeric(7,2),
    alt_description character varying(10),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: units_of_measure_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.units_of_measure_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: units_of_measure_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.units_of_measure_id_seq OWNED BY public.units_of_measure.id;


--
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    code character varying(15),
    name character varying(255) NOT NULL,
    email character varying(255),
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    legacy_password character varying(20),
    level character varying(20),
    permissions json,
    rate numeric(7,2),
    remember_token character varying(100),
    created_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    is_active boolean DEFAULT true NOT NULL,
    role_id bigint,
    must_change_password boolean DEFAULT false NOT NULL
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: value_point_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.value_point_items (
    id bigint NOT NULL,
    value_point_id bigint NOT NULL,
    line_number smallint NOT NULL,
    points numeric(13,2) NOT NULL,
    base_amount numeric(13,2),
    point_rate numeric(7,4),
    remarks character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: value_point_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.value_point_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: value_point_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.value_point_items_id_seq OWNED BY public.value_point_items.id;


--
-- Name: value_points; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.value_points (
    id bigint NOT NULL,
    customer_value_card_id bigint NOT NULL,
    type character varying(10) NOT NULL,
    doc_date date NOT NULL,
    total_points numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    total_base_amount numeric(13,2),
    reference_type character varying(30),
    reference_id bigint,
    remarks character varying(100),
    doc_status_id bigint NOT NULL,
    posted_at timestamp(0) without time zone,
    cancelled_at timestamp(0) without time zone,
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: value_points_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.value_points_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: value_points_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.value_points_id_seq OWNED BY public.value_points.id;


--
-- Name: van_loading_lines; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.van_loading_lines (
    id bigint NOT NULL,
    van_loading_id bigint NOT NULL,
    doc_type character varying(4),
    list_tag character varying(1),
    tag public.tag_kind,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    scanned_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    uom public.uom_kind,
    conversion numeric(7,2) DEFAULT '1'::numeric NOT NULL,
    price numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    gross numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    van_unit_price numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    van_invoice_price numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    van_unit_cost numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    van_invoice_cost numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    vat numeric(13,2),
    ord_uom public.uom_kind,
    ord_conv numeric(7,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    supplier_cost numeric(13,2),
    department integer,
    classification integer,
    category integer,
    sub_category integer,
    item_type character varying(1),
    taxable boolean DEFAULT false NOT NULL,
    with_serial boolean DEFAULT false NOT NULL,
    with_expiry boolean DEFAULT false NOT NULL,
    location public.location_kind,
    stat character varying(1),
    disc_code smallint,
    disc_1 numeric(13,2),
    disc_2 numeric(13,2),
    disc_3 numeric(13,2),
    disc_4 numeric(13,2),
    disc_5 numeric(13,2),
    disc_amount numeric(13,2),
    disc_str character varying(20),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    discount_tag_id bigint,
    supplier_id bigint,
    salesman_id bigint
);


--
-- Name: van_loading_lines_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.van_loading_lines_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: van_loading_lines_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.van_loading_lines_id_seq OWNED BY public.van_loading_lines.id;


--
-- Name: van_loading_returns; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.van_loading_returns (
    id bigint NOT NULL,
    van_loading_id bigint NOT NULL,
    doc_type character varying(4),
    list_tag character varying(1),
    tag public.tag_kind,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    out_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    out_uom public.uom_kind,
    out_conv numeric(7,2) DEFAULT '1'::numeric NOT NULL,
    out_price numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    out_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    in_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    in_uom public.uom_kind,
    in_conv numeric(7,2) DEFAULT '1'::numeric NOT NULL,
    in_price numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    in_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    credited_in_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    gross numeric(13,2),
    vat numeric(13,2),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    location public.location_kind,
    stat character varying(1),
    disc_code smallint,
    disc_1 numeric(13,2),
    disc_2 numeric(13,2),
    disc_3 numeric(13,2),
    disc_4 numeric(13,2),
    disc_5 numeric(13,2),
    disc_amount numeric(13,2),
    disc_str character varying(20),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    discount_tag_id bigint,
    salesman_id bigint
);


--
-- Name: van_loading_returns_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.van_loading_returns_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: van_loading_returns_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.van_loading_returns_id_seq OWNED BY public.van_loading_returns.id;


--
-- Name: van_loadings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.van_loadings (
    id bigint NOT NULL,
    t6_doc integer,
    doc_type character varying(4),
    status character varying(10) DEFAULT 'OPEN'::character varying NOT NULL,
    print_status character varying(20),
    picker character varying(35),
    volume numeric(7,2),
    volume_uom public.volume_uom_kind,
    weight numeric(13,2),
    weight_uom public.weight_uom_kind,
    doc_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    scan_tag boolean,
    area character varying(30),
    route smallint,
    salesman_route_code character varying(20),
    salesman_route_name character varying(30),
    os_date date,
    delivery_date date,
    si_no integer,
    si_date date,
    ref_no character varying(15),
    ref_date date,
    location public.location_kind,
    vehicle character varying(15),
    vehicle_desc character varying(30),
    terms numeric(5,2),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    discount_code smallint,
    pdisc_1 numeric(13,2),
    pdisc_2 numeric(13,2),
    pdisc_3 numeric(13,2),
    pdisc_4 numeric(13,2),
    pdisc_5 numeric(13,2),
    additional_disc numeric(13,2),
    item_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    loaded_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    loaded_value numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    loaded_cost numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    sold_qty numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    sold_value numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    pay_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    balance numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    return_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    return_cost numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    discount_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    item_disc_amount numeric(13,2) DEFAULT '0'::numeric NOT NULL,
    pay_type public.pay_type_kind,
    invoicing public.invoicing_kind,
    created_by bigint,
    updated_by bigint,
    posted_at timestamp(0) without time zone,
    printed_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    pay_status_id bigint,
    posted_by_id bigint,
    printed_by_id bigint,
    salesman_id bigint,
    customer_group_id bigint
);


--
-- Name: van_loadings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.van_loadings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: van_loadings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.van_loadings_id_seq OWNED BY public.van_loadings.id;


--
-- Name: vehicles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vehicles (
    id bigint NOT NULL,
    code character varying(15) NOT NULL,
    name character varying(30),
    van_delivery_doc integer,
    busy character varying(1),
    tag public.tag_kind,
    capacity numeric(13,2),
    load numeric(13,2),
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: vehicles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vehicles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vehicles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vehicles_id_seq OWNED BY public.vehicles.id;


--
-- Name: vendor_invoices; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vendor_invoices (
    id bigint NOT NULL,
    legacy_invoice_id integer,
    vendor_id bigint,
    legacy_vendor_id integer,
    voucher_id bigint,
    legacy_voucher_no bigint,
    company_id bigint,
    legacy_company_id integer,
    invoice_no character varying(255),
    parent_invoice_no character varying(255),
    term_code character varying(30),
    is_paid character varying(1),
    trans_date date,
    invoice_date date,
    accounting_date date,
    due_date date,
    amount numeric(15,2),
    discount numeric(15,2),
    discrepancy numeric(15,2),
    net_amount numeric(15,2),
    ewt_amount numeric(15,2),
    is_ewt character varying(1),
    is_manual character varying(1),
    is_recon character varying(1),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: vendor_invoices_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vendor_invoices_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vendor_invoices_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vendor_invoices_id_seq OWNED BY public.vendor_invoices.id;


--
-- Name: vendors; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vendors (
    id bigint NOT NULL,
    legacy_vendor_id integer,
    vendor_code character varying(20),
    name character varying(255),
    contact_person character varying(255),
    address character varying(255),
    phone character varying(50),
    fax character varying(50),
    email character varying(255),
    url character varying(255),
    tin_no character varying(30),
    term_code character varying(10),
    alt_name character varying(255),
    remarks character varying(255),
    supplier_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: vendors_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vendors_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vendors_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vendors_id_seq OWNED BY public.vendors.id;


--
-- Name: voucher_accounts; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.voucher_accounts (
    id bigint NOT NULL,
    voucher_id bigint NOT NULL,
    legacy_entry_id integer,
    account_code character varying(30),
    trans_date date,
    entry_date date,
    entry_ref character varying(20),
    particulars text,
    debit numeric(13,2),
    credit numeric(13,2),
    remarks text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: voucher_accounts_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.voucher_accounts_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: voucher_accounts_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.voucher_accounts_id_seq OWNED BY public.voucher_accounts.id;


--
-- Name: voucher_adjustments; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.voucher_adjustments (
    id bigint NOT NULL,
    voucher_id bigint NOT NULL,
    legacy_entry_id integer,
    nature_id bigint,
    trans_date date,
    entry_date date,
    entry_ref character varying(20),
    remarks text,
    amount numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: voucher_adjustments_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.voucher_adjustments_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: voucher_adjustments_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.voucher_adjustments_id_seq OWNED BY public.voucher_adjustments.id;


--
-- Name: voucher_deductions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.voucher_deductions (
    id bigint NOT NULL,
    voucher_id bigint NOT NULL,
    legacy_entry_id integer,
    nature_id bigint,
    trans_date date,
    entry_date date,
    entry_ref character varying(20),
    remarks text,
    amount numeric(13,2),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: voucher_deductions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.voucher_deductions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: voucher_deductions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.voucher_deductions_id_seq OWNED BY public.voucher_deductions.id;


--
-- Name: vouchers; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vouchers (
    id bigint NOT NULL,
    doc_status_id bigint,
    legacy_voucher_no bigint,
    vendor_id bigint,
    legacy_vendor_id integer,
    date date,
    "time" time(0) without time zone,
    voucher_type character varying(30),
    voucher_code character varying(10),
    particulars text,
    particulars_ext text,
    pay_to character varying(255),
    address character varying(255),
    amount numeric(13,2),
    invoice_amount numeric(13,2),
    deduction_amount numeric(13,2),
    adjustment_amount numeric(13,2),
    ewt_amount numeric(13,2),
    invoice_no character varying(255),
    po_no character varying(255),
    journal_no bigint,
    check_amount numeric(13,2),
    check_no character varying(50),
    check_date date,
    check_bank character varying(255),
    prepared_by character varying(255),
    checked_by character varying(255),
    approved_by character varying(255),
    received_by character varying(255),
    requested_by character varying(255),
    project_id character varying(10),
    project_name character varying(255),
    expense_id character varying(255),
    is_expense character varying(1),
    has_ewt character varying(1),
    is_prepaid character varying(1),
    vouch_status character varying(1),
    date_posted date,
    posted_by character varying(255),
    date_cancelled date,
    printed_check integer,
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    unposted_reason character varying(100)
);


--
-- Name: vouchers_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vouchers_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vouchers_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vouchers_id_seq OWNED BY public.vouchers.id;


--
-- Name: warehouse_manifest_documents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.warehouse_manifest_documents (
    id bigint NOT NULL,
    warehouse_manifest_id bigint NOT NULL,
    doc_date date,
    si_number numeric(11,0),
    si_date date,
    delivery_date date,
    os_number numeric(11,0),
    os_date date,
    cr_number numeric(11,0),
    cr_date date,
    ref_no character varying(15),
    ref_date date,
    ref_type smallint,
    location public.location_kind,
    customer_code character varying(15),
    company character varying(50),
    vehicle character varying(15),
    vehicle_description character varying(30),
    terms numeric(8,2),
    due_date date,
    remarks character varying(100),
    gross_amount numeric(13,2),
    discount_code smallint,
    percent_discount_1 numeric(13,2),
    percent_discount_2 numeric(13,2),
    percent_discount_3 numeric(13,2),
    percent_discount_4 numeric(13,2),
    percent_discount_5 numeric(13,2),
    additional_discount numeric(13,2),
    item_amount numeric(13,2),
    si_amount numeric(13,2),
    si_vat numeric(13,2),
    si_qty numeric(13,2),
    si_cost numeric(13,2),
    pay_amount numeric(13,2),
    balance numeric(13,2),
    return_amount numeric(13,2),
    deposit_amount numeric(13,2),
    return_cost numeric(13,2),
    discount_amount numeric(13,2),
    item_discount_amount numeric(13,2),
    pay_type public.pay_type_kind,
    pay_type_amount numeric(13,2),
    pay_ref_no character varying(20),
    pay_ref_date date,
    pay_reference character varying(30),
    van_delivery_doc integer,
    company_id_legacy smallint,
    ar_do character varying(15),
    created_by bigint,
    updated_by bigint,
    deleted_at timestamp(0) without time zone,
    cancelled_reason character varying(30),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    doc_status_id bigint,
    pay_status_id bigint,
    discount_tag_id bigint,
    salesman_id bigint,
    customer_group_id bigint
);


--
-- Name: warehouse_manifest_documents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.warehouse_manifest_documents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: warehouse_manifest_documents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.warehouse_manifest_documents_id_seq OWNED BY public.warehouse_manifest_documents.id;


--
-- Name: warehouse_manifest_line_items; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.warehouse_manifest_line_items (
    id bigint NOT NULL,
    wrr_no integer,
    doc_no integer,
    line_number integer NOT NULL,
    item_id bigint,
    item_description character varying(35),
    price_level smallint,
    qty numeric(13,2),
    uom public.uom_kind,
    conversion numeric(7,2),
    price numeric(13,2),
    amount numeric(13,2),
    gross numeric(13,2),
    vat numeric(13,2),
    discount_code smallint,
    discount_1 numeric(13,2),
    discount_2 numeric(13,2),
    discount_3 numeric(13,2),
    discount_4 numeric(13,2),
    discount_5 numeric(13,2),
    discount_additional numeric(13,2),
    discount_amount numeric(13,2),
    discount_string character varying(20),
    net_cost numeric(13,2),
    unit_net_cost numeric(13,2),
    os_qty numeric(13,2),
    os_conversion numeric(7,2),
    return_qty numeric(13,2),
    return_conversion numeric(7,2),
    scan_qty numeric(13,2),
    scan_conversion numeric(7,2),
    supplier_cost numeric(13,2),
    item_type character varying(1),
    taxable boolean,
    with_serial boolean,
    with_expiry boolean,
    serial_no character varying(20),
    lot_no character varying(20),
    expiry date,
    location public.location_kind,
    transaction_type public.transaction_type_kind,
    tag public.tag_kind,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    discount_tag_id bigint,
    supplier_id bigint,
    salesman_id bigint,
    is_processed boolean
);


--
-- Name: warehouse_manifest_line_items_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.warehouse_manifest_line_items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: warehouse_manifest_line_items_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.warehouse_manifest_line_items_id_seq OWNED BY public.warehouse_manifest_line_items.id;


--
-- Name: warehouse_manifests; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.warehouse_manifests (
    id bigint NOT NULL,
    picklist_no integer,
    team_lead_name character varying(50),
    do_ref_no integer,
    do_tag boolean,
    rs_ref_no integer,
    rs_tag boolean,
    cancelled_reason character varying(255),
    created_by bigint,
    updated_by bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    team_lead_id bigint,
    doc_status_id bigint,
    deleted_at timestamp(0) without time zone
);


--
-- Name: warehouse_manifests_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.warehouse_manifests_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: warehouse_manifests_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.warehouse_manifests_id_seq OWNED BY public.warehouse_manifests.id;


--
-- Name: acc_banks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.acc_banks ALTER COLUMN id SET DEFAULT nextval('public.acc_banks_id_seq'::regclass);


--
-- Name: acc_companies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.acc_companies ALTER COLUMN id SET DEFAULT nextval('public.acc_companies_id_seq'::regclass);


--
-- Name: add_ons id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.add_ons ALTER COLUMN id SET DEFAULT nextval('public.add_ons_id_seq'::regclass);


--
-- Name: ap_deductions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ap_deductions ALTER COLUMN id SET DEFAULT nextval('public.ap_deductions_id_seq'::regclass);


--
-- Name: ar_codes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_codes ALTER COLUMN id SET DEFAULT nextval('public.ar_codes_id_seq'::regclass);


--
-- Name: ar_ledger_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items ALTER COLUMN id SET DEFAULT nextval('public.ar_ledger_items_id_seq'::regclass);


--
-- Name: ar_ledgers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers ALTER COLUMN id SET DEFAULT nextval('public.ar_ledgers_id_seq'::regclass);


--
-- Name: ar_payment_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payment_items ALTER COLUMN id SET DEFAULT nextval('public.ar_payment_items_id_seq'::regclass);


--
-- Name: ar_payments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments ALTER COLUMN id SET DEFAULT nextval('public.ar_payments_id_seq'::regclass);


--
-- Name: areas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas ALTER COLUMN id SET DEFAULT nextval('public.areas_id_seq'::regclass);


--
-- Name: audit_trails id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_trails ALTER COLUMN id SET DEFAULT nextval('public.audit_trails_id_seq'::regclass);


--
-- Name: bad_order_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bad_order_types ALTER COLUMN id SET DEFAULT nextval('public.bad_order_types_id_seq'::regclass);


--
-- Name: banks id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.banks ALTER COLUMN id SET DEFAULT nextval('public.banks_id_seq'::regclass);


--
-- Name: branches id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches ALTER COLUMN id SET DEFAULT nextval('public.branches_id_seq'::regclass);


--
-- Name: cash_denominations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_denominations ALTER COLUMN id SET DEFAULT nextval('public.cash_denominations_id_seq'::regclass);


--
-- Name: cashier_deposits id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_deposits ALTER COLUMN id SET DEFAULT nextval('public.cashier_deposits_id_seq'::regclass);


--
-- Name: cashier_switchings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings ALTER COLUMN id SET DEFAULT nextval('public.cashier_switchings_id_seq'::regclass);


--
-- Name: categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories ALTER COLUMN id SET DEFAULT nextval('public.categories_id_seq'::regclass);


--
-- Name: chart_accounts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.chart_accounts ALTER COLUMN id SET DEFAULT nextval('public.chart_accounts_id_seq'::regclass);


--
-- Name: cheque_applications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheque_applications ALTER COLUMN id SET DEFAULT nextval('public.cheque_applications_id_seq'::regclass);


--
-- Name: cheques id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques ALTER COLUMN id SET DEFAULT nextval('public.cheques_id_seq'::regclass);


--
-- Name: classifications id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classifications ALTER COLUMN id SET DEFAULT nextval('public.classifications_id_seq'::regclass);


--
-- Name: cn_customers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cn_customers ALTER COLUMN id SET DEFAULT nextval('public.cn_customers_id_seq'::regclass);


--
-- Name: cn_locations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cn_locations ALTER COLUMN id SET DEFAULT nextval('public.cn_locations_id_seq'::regclass);


--
-- Name: companies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies ALTER COLUMN id SET DEFAULT nextval('public.companies_id_seq'::regclass);


--
-- Name: cost_histories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cost_histories ALTER COLUMN id SET DEFAULT nextval('public.cost_histories_id_seq'::regclass);


--
-- Name: credit_memo_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memo_items ALTER COLUMN id SET DEFAULT nextval('public.credit_memo_items_id_seq'::regclass);


--
-- Name: credit_memos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos ALTER COLUMN id SET DEFAULT nextval('public.credit_memos_id_seq'::regclass);


--
-- Name: credit_note_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_note_items ALTER COLUMN id SET DEFAULT nextval('public.credit_note_items_id_seq'::regclass);


--
-- Name: credit_notes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_notes ALTER COLUMN id SET DEFAULT nextval('public.credit_notes_id_seq'::regclass);


--
-- Name: customer_discounts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_discounts ALTER COLUMN id SET DEFAULT nextval('public.customer_discounts_id_seq'::regclass);


--
-- Name: customer_groups id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_groups ALTER COLUMN id SET DEFAULT nextval('public.customer_groups_id_seq'::regclass);


--
-- Name: customer_histories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_histories ALTER COLUMN id SET DEFAULT nextval('public.customer_histories_id_seq'::regclass);


--
-- Name: customer_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_types ALTER COLUMN id SET DEFAULT nextval('public.customer_types_id_seq'::regclass);


--
-- Name: customer_value_cards id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_value_cards ALTER COLUMN id SET DEFAULT nextval('public.customer_value_cards_id_seq'::regclass);


--
-- Name: customers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers ALTER COLUMN id SET DEFAULT nextval('public.customers_id_seq'::regclass);


--
-- Name: damage_memo_details id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_details ALTER COLUMN id SET DEFAULT nextval('public.damage_memo_details_id_seq'::regclass);


--
-- Name: damage_memo_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_items ALTER COLUMN id SET DEFAULT nextval('public.damage_memo_items_id_seq'::regclass);


--
-- Name: damage_memos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos ALTER COLUMN id SET DEFAULT nextval('public.damage_memos_id_seq'::regclass);


--
-- Name: delivery_entries id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_entries ALTER COLUMN id SET DEFAULT nextval('public.delivery_entries_id_seq'::regclass);


--
-- Name: delivery_infos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_infos ALTER COLUMN id SET DEFAULT nextval('public.delivery_infos_id_seq'::regclass);


--
-- Name: departments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.departments ALTER COLUMN id SET DEFAULT nextval('public.departments_id_seq'::regclass);


--
-- Name: depository_accounts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depository_accounts ALTER COLUMN id SET DEFAULT nextval('public.depository_accounts_id_seq'::regclass);


--
-- Name: discount_tags id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discount_tags ALTER COLUMN id SET DEFAULT nextval('public.discount_tags_id_seq'::regclass);


--
-- Name: discounts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discounts ALTER COLUMN id SET DEFAULT nextval('public.discounts_id_seq'::regclass);


--
-- Name: dispatch_clearing_credit_notes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_credit_notes ALTER COLUMN id SET DEFAULT nextval('public.dispatch_clearing_credit_notes_id_seq'::regclass);


--
-- Name: dispatch_clearing_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_items ALTER COLUMN id SET DEFAULT nextval('public.dispatch_clearing_items_id_seq'::regclass);


--
-- Name: dispatch_clearings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearings ALTER COLUMN id SET DEFAULT nextval('public.dispatch_clearings_id_seq'::regclass);


--
-- Name: doc_statuses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.doc_statuses ALTER COLUMN id SET DEFAULT nextval('public.doc_statuses_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: invoice_terms id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice_terms ALTER COLUMN id SET DEFAULT nextval('public.invoice_terms_id_seq'::regclass);


--
-- Name: item_histories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_histories ALTER COLUMN id SET DEFAULT nextval('public.item_histories_id_seq'::regclass);


--
-- Name: item_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_types ALTER COLUMN id SET DEFAULT nextval('public.item_types_id_seq'::regclass);


--
-- Name: items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items ALTER COLUMN id SET DEFAULT nextval('public.items_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: journal_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_lines ALTER COLUMN id SET DEFAULT nextval('public.journal_lines_id_seq'::regclass);


--
-- Name: journals id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journals ALTER COLUMN id SET DEFAULT nextval('public.journals_id_seq'::regclass);


--
-- Name: location_transfer_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfer_items ALTER COLUMN id SET DEFAULT nextval('public.location_transfer_items_id_seq'::regclass);


--
-- Name: location_transfers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfers ALTER COLUMN id SET DEFAULT nextval('public.location_transfers_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: misc_stock_in_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_in_items ALTER COLUMN id SET DEFAULT nextval('public.misc_stock_in_items_id_seq'::regclass);


--
-- Name: misc_stock_ins id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins ALTER COLUMN id SET DEFAULT nextval('public.misc_stock_ins_id_seq'::regclass);


--
-- Name: misc_stock_out_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_out_items ALTER COLUMN id SET DEFAULT nextval('public.misc_stock_out_items_id_seq'::regclass);


--
-- Name: misc_stock_outs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs ALTER COLUMN id SET DEFAULT nextval('public.misc_stock_outs_id_seq'::regclass);


--
-- Name: modules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.modules ALTER COLUMN id SET DEFAULT nextval('public.modules_id_seq'::regclass);


--
-- Name: movement_types id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.movement_types ALTER COLUMN id SET DEFAULT nextval('public.movement_types_id_seq'::regclass);


--
-- Name: number_counters id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.number_counters ALTER COLUMN id SET DEFAULT nextval('public.number_counters_id_seq'::regclass);


--
-- Name: order_slip_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slip_items ALTER COLUMN id SET DEFAULT nextval('public.order_slip_items_id_seq'::regclass);


--
-- Name: order_slips id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips ALTER COLUMN id SET DEFAULT nextval('public.order_slips_id_seq'::regclass);


--
-- Name: pay_statuses id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pay_statuses ALTER COLUMN id SET DEFAULT nextval('public.pay_statuses_id_seq'::regclass);


--
-- Name: payees id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payees ALTER COLUMN id SET DEFAULT nextval('public.payees_id_seq'::regclass);


--
-- Name: payment_remittance_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittance_items ALTER COLUMN id SET DEFAULT nextval('public.payment_remittance_items_id_seq'::regclass);


--
-- Name: payment_remittances id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances ALTER COLUMN id SET DEFAULT nextval('public.payment_remittances_id_seq'::regclass);


--
-- Name: permissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions ALTER COLUMN id SET DEFAULT nextval('public.permissions_id_seq'::regclass);


--
-- Name: personal_access_tokens id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens ALTER COLUMN id SET DEFAULT nextval('public.personal_access_tokens_id_seq'::regclass);


--
-- Name: physical_inventories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories ALTER COLUMN id SET DEFAULT nextval('public.physical_inventories_id_seq'::regclass);


--
-- Name: physical_inventory_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventory_items ALTER COLUMN id SET DEFAULT nextval('public.physical_inventory_items_id_seq'::regclass);


--
-- Name: picklist_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_lines ALTER COLUMN id SET DEFAULT nextval('public.picklist_lines_id_seq'::regclass);


--
-- Name: picklist_scan_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_scan_items ALTER COLUMN id SET DEFAULT nextval('public.picklist_scan_items_id_seq'::regclass);


--
-- Name: picklists id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists ALTER COLUMN id SET DEFAULT nextval('public.picklists_id_seq'::regclass);


--
-- Name: pickup_authorities id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities ALTER COLUMN id SET DEFAULT nextval('public.pickup_authorities_id_seq'::regclass);


--
-- Name: pickup_authority_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authority_items ALTER COLUMN id SET DEFAULT nextval('public.pickup_authority_items_id_seq'::regclass);


--
-- Name: principals id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.principals ALTER COLUMN id SET DEFAULT nextval('public.principals_id_seq'::regclass);


--
-- Name: programs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.programs ALTER COLUMN id SET DEFAULT nextval('public.programs_id_seq'::regclass);


--
-- Name: purchase_order_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_order_items ALTER COLUMN id SET DEFAULT nextval('public.purchase_order_items_id_seq'::regclass);


--
-- Name: purchase_orders id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders ALTER COLUMN id SET DEFAULT nextval('public.purchase_orders_id_seq'::regclass);


--
-- Name: return_credit_notes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.return_credit_notes ALTER COLUMN id SET DEFAULT nextval('public.return_credit_notes_id_seq'::regclass);


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);


--
-- Name: rounding_rules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rounding_rules ALTER COLUMN id SET DEFAULT nextval('public.rounding_rules_id_seq'::regclass);


--
-- Name: routes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.routes ALTER COLUMN id SET DEFAULT nextval('public.routes_id_seq'::regclass);


--
-- Name: sales_invoice_archives id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives ALTER COLUMN id SET DEFAULT nextval('public.sales_invoice_archives_id_seq'::regclass);


--
-- Name: sales_invoice_item_extensions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_item_extensions ALTER COLUMN id SET DEFAULT nextval('public.sales_invoice_item_extensions_id_seq'::regclass);


--
-- Name: sales_invoice_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_items ALTER COLUMN id SET DEFAULT nextval('public.sales_invoice_items_id_seq'::regclass);


--
-- Name: sales_invoices id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices ALTER COLUMN id SET DEFAULT nextval('public.sales_invoices_id_seq'::regclass);


--
-- Name: salesman_groups id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_groups ALTER COLUMN id SET DEFAULT nextval('public.salesman_groups_id_seq'::regclass);


--
-- Name: salesman_phones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_phones ALTER COLUMN id SET DEFAULT nextval('public.salesman_phones_id_seq'::regclass);


--
-- Name: salesmen id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesmen ALTER COLUMN id SET DEFAULT nextval('public.salesmen_id_seq'::regclass);


--
-- Name: scan_invoice_outstandings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_outstandings ALTER COLUMN id SET DEFAULT nextval('public.scan_invoice_outstandings_id_seq'::regclass);


--
-- Name: scan_invoice_pending_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items ALTER COLUMN id SET DEFAULT nextval('public.scan_invoice_pending_items_id_seq'::regclass);


--
-- Name: scan_invoice_return_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_return_items ALTER COLUMN id SET DEFAULT nextval('public.scan_invoice_return_items_id_seq'::regclass);


--
-- Name: scan_invoice_returns id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns ALTER COLUMN id SET DEFAULT nextval('public.scan_invoice_returns_id_seq'::regclass);


--
-- Name: servicing_order_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_order_lines ALTER COLUMN id SET DEFAULT nextval('public.servicing_order_lines_id_seq'::regclass);


--
-- Name: servicing_orders id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders ALTER COLUMN id SET DEFAULT nextval('public.servicing_orders_id_seq'::regclass);


--
-- Name: sites id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sites ALTER COLUMN id SET DEFAULT nextval('public.sites_id_seq'::regclass);


--
-- Name: sms_bad_order_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_bad_order_items ALTER COLUMN id SET DEFAULT nextval('public.sms_bad_order_items_id_seq'::regclass);


--
-- Name: sms_messages id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_messages ALTER COLUMN id SET DEFAULT nextval('public.sms_messages_id_seq'::regclass);


--
-- Name: stock_adjustment_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustment_items ALTER COLUMN id SET DEFAULT nextval('public.stock_adjustment_items_id_seq'::regclass);


--
-- Name: stock_adjustments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustments ALTER COLUMN id SET DEFAULT nextval('public.stock_adjustments_id_seq'::regclass);


--
-- Name: stock_locations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_locations ALTER COLUMN id SET DEFAULT nextval('public.stock_locations_id_seq'::regclass);


--
-- Name: stock_receiving_batches id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_batches ALTER COLUMN id SET DEFAULT nextval('public.stock_receiving_batches_id_seq'::regclass);


--
-- Name: stock_receiving_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_items ALTER COLUMN id SET DEFAULT nextval('public.stock_receiving_items_id_seq'::regclass);


--
-- Name: stock_receivings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receivings ALTER COLUMN id SET DEFAULT nextval('public.stock_receivings_id_seq'::regclass);


--
-- Name: sub_categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sub_categories ALTER COLUMN id SET DEFAULT nextval('public.sub_categories_id_seq'::regclass);


--
-- Name: supplier_histories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_histories ALTER COLUMN id SET DEFAULT nextval('public.supplier_histories_id_seq'::regclass);


--
-- Name: suppliers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suppliers ALTER COLUMN id SET DEFAULT nextval('public.suppliers_id_seq'::regclass);


--
-- Name: team_leaders id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.team_leaders ALTER COLUMN id SET DEFAULT nextval('public.team_leaders_id_seq'::regclass);


--
-- Name: transfer_in_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_in_items ALTER COLUMN id SET DEFAULT nextval('public.transfer_in_items_id_seq'::regclass);


--
-- Name: transfer_ins id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins ALTER COLUMN id SET DEFAULT nextval('public.transfer_ins_id_seq'::regclass);


--
-- Name: transfer_out_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_out_items ALTER COLUMN id SET DEFAULT nextval('public.transfer_out_items_id_seq'::regclass);


--
-- Name: transfer_outs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs ALTER COLUMN id SET DEFAULT nextval('public.transfer_outs_id_seq'::regclass);


--
-- Name: units_of_measure id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.units_of_measure ALTER COLUMN id SET DEFAULT nextval('public.units_of_measure_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: value_point_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_point_items ALTER COLUMN id SET DEFAULT nextval('public.value_point_items_id_seq'::regclass);


--
-- Name: value_points id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_points ALTER COLUMN id SET DEFAULT nextval('public.value_points_id_seq'::regclass);


--
-- Name: van_loading_lines id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_lines ALTER COLUMN id SET DEFAULT nextval('public.van_loading_lines_id_seq'::regclass);


--
-- Name: van_loading_returns id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_returns ALTER COLUMN id SET DEFAULT nextval('public.van_loading_returns_id_seq'::regclass);


--
-- Name: van_loadings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings ALTER COLUMN id SET DEFAULT nextval('public.van_loadings_id_seq'::regclass);


--
-- Name: vehicles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicles ALTER COLUMN id SET DEFAULT nextval('public.vehicles_id_seq'::regclass);


--
-- Name: vendor_invoices id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_invoices ALTER COLUMN id SET DEFAULT nextval('public.vendor_invoices_id_seq'::regclass);


--
-- Name: vendors id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendors ALTER COLUMN id SET DEFAULT nextval('public.vendors_id_seq'::regclass);


--
-- Name: voucher_accounts id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_accounts ALTER COLUMN id SET DEFAULT nextval('public.voucher_accounts_id_seq'::regclass);


--
-- Name: voucher_adjustments id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_adjustments ALTER COLUMN id SET DEFAULT nextval('public.voucher_adjustments_id_seq'::regclass);


--
-- Name: voucher_deductions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_deductions ALTER COLUMN id SET DEFAULT nextval('public.voucher_deductions_id_seq'::regclass);


--
-- Name: vouchers id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vouchers ALTER COLUMN id SET DEFAULT nextval('public.vouchers_id_seq'::regclass);


--
-- Name: warehouse_manifest_documents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents ALTER COLUMN id SET DEFAULT nextval('public.warehouse_manifest_documents_id_seq'::regclass);


--
-- Name: warehouse_manifest_line_items id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_line_items ALTER COLUMN id SET DEFAULT nextval('public.warehouse_manifest_line_items_id_seq'::regclass);


--
-- Name: warehouse_manifests id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifests ALTER COLUMN id SET DEFAULT nextval('public.warehouse_manifests_id_seq'::regclass);


--
-- Data for Name: acc_banks; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: acc_companies; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: add_ons; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: ap_deductions; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: ar_codes; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: ar_ledger_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: ar_ledgers; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: ar_payment_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: ar_payments; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: areas; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: audit_trails; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: bad_order_types; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: banks; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: branches; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.branches (id, code, name, address_1, address_2, phone_1, phone_2, created_by, created_at, updated_at) VALUES (1, '001', 'MEGA FISHING CORPORATION-A', NULL, NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.branches (id, code, name, address_1, address_2, phone_1, phone_2, created_by, created_at, updated_at) VALUES (2, '01', 'SUPPLIER-A', NULL, NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.branches (id, code, name, address_1, address_2, phone_1, phone_2, created_by, created_at, updated_at) VALUES (3, '18997878500123', '18997878500123', NULL, NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.branches (id, code, name, address_1, address_2, phone_1, phone_2, created_by, created_at, updated_at) VALUES (4, 'C3433', 'TRADESURE CONSUMER GOODS DISTRIBUTION', NULL, NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.branches (id, code, name, address_1, address_2, phone_1, phone_2, created_by, created_at, updated_at) VALUES (5, 'C776', 'CDI GROCERY', NULL, NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.branches (id, code, name, address_1, address_2, phone_1, phone_2, created_by, created_at, updated_at) VALUES (6, 'V120', 'CHASE DISTRIBUTION INC.,', NULL, NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.branches (id, code, name, address_1, address_2, phone_1, phone_2, created_by, created_at, updated_at) VALUES (7, 'V124', 'UNITED FAMILY FOOD PHILIPPINES INC.', NULL, NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');


--
-- Data for Name: cache; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cache_locks; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cash_denominations; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cashier_deposits; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cashier_switchings; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: categories; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: chart_accounts; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cheque_applications; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cheques; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: classifications; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cn_customers; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cn_locations; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: companies; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: cost_histories; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: credit_memo_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: credit_memos; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: credit_note_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: credit_notes; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: customer_discounts; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: customer_groups; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: customer_histories; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: customer_types; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: customer_value_cards; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: customers; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: damage_memo_details; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: damage_memo_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: damage_memos; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: deduction_natures; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: delivery_entries; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: delivery_infos; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: departments; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: depository_accounts; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: discount_tags; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.discount_tags (id, name, display_order, created_at, updated_at, code) VALUES (1, 'Untagged', 10, '2026-12-21 03:41:54', '2026-12-21 03:41:54', '0');
INSERT INTO public.discount_tags (id, name, display_order, created_at, updated_at, code) VALUES (2, 'In-House', 20, '2026-12-21 03:41:54', '2026-12-21 03:41:54', '1');
INSERT INTO public.discount_tags (id, name, display_order, created_at, updated_at, code) VALUES (3, 'Supplier', 30, '2026-12-21 03:41:54', '2026-12-21 03:41:54', '2');


--
-- Data for Name: discounts; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: dispatch_clearing_credit_notes; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: dispatch_clearing_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: dispatch_clearings; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: doc_statuses; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (1, 'OPEN', 10, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (2, 'SCANNING', 20, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (3, 'PENDING', 30, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (4, 'RELEASED', 40, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (5, 'LOADING', 50, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (6, 'PRINTED', 60, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (7, 'POSTED', 70, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (8, 'CLEARED', 80, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (9, 'RETURNED', 90, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (10, 'CANCELLED', 100, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (11, 'SCAN_STAGED', 5, '2026-12-21 03:41:57', '2026-12-21 03:41:57');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (12, 'COMPLETING', 8, '2026-12-21 03:41:57', '2026-12-21 03:41:57');
INSERT INTO public.doc_statuses (id, name, display_order, created_at, updated_at) VALUES (13, 'CLOSED', 75, '2026-12-21 03:42:06', '2026-12-21 03:42:06');


--
-- Data for Name: failed_jobs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: invoice_terms; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: item_histories; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: item_types; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: job_batches; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: jobs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: journal_lines; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: journals; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: location_transfer_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: location_transfers; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: migrations; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.migrations (id, migration, batch) VALUES (1, '0001_01_01_000000_create_users_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (2, '0001_01_01_000001_create_cache_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (3, '0001_01_01_000002_create_jobs_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (4, '2026_03_12_000001_create_departments_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (5, '2026_03_12_000002_create_classifications_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (6, '2026_03_12_000003_create_categories_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (7, '2026_03_12_000004_create_sub_categories_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (8, '2026_03_12_000005_create_customer_types_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (9, '2026_03_12_000006_create_customer_groups_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (10, '2026_03_12_000007_create_areas_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (11, '2026_03_12_000008_create_routes_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (12, '2026_03_12_000009_create_salesman_groups_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (13, '2026_03_12_000010_create_banks_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (14, '2026_03_12_000011_create_depository_accounts_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (15, '2026_03_12_000012_create_ar_codes_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (16, '2026_03_12_000013_create_companies_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (17, '2026_03_12_000014_create_modules_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (18, '2026_03_12_000015_create_units_of_measure_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (19, '2026_03_12_000016_create_stock_locations_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (20, '2026_03_12_000017_create_bad_order_types_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (21, '2026_03_12_000018_create_branches_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (22, '2026_03_12_000019_create_discounts_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (23, '2026_03_12_000020_create_add_ons_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (24, '2026_03_12_000021_create_rounding_rules_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (25, '2026_03_12_000022_create_vehicles_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (26, '2026_03_12_000023_create_suppliers_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (27, '2026_03_12_000024_create_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (28, '2026_03_12_000025_create_salesmen_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (29, '2026_03_12_000026_create_customers_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (30, '2026_03_12_000027_create_sales_invoices_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (31, '2026_03_12_000028_create_sales_invoice_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (32, '2026_03_12_000029_create_order_slips_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (33, '2026_03_12_000030_create_order_slip_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (34, '2026_03_12_000031_create_credit_memos_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (35, '2026_03_12_000032_create_credit_memo_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (36, '2026_03_12_000033_create_dispatch_clearings_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (37, '2026_03_12_000034_create_dispatch_clearing_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (38, '2026_03_12_000035_create_warehouse_manifests_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (39, '2026_03_12_000036_create_warehouse_manifest_documents_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (40, '2026_03_12_000037_create_warehouse_manifest_line_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (41, '2026_03_12_000038_create_stock_receivings_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (42, '2026_03_12_000039_create_stock_receiving_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (43, '2026_03_12_000040_create_stock_receiving_batches_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (44, '2026_03_12_000041_create_ar_ledgers_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (45, '2026_03_12_000042_create_ar_ledger_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (46, '2026_03_12_000043_create_ar_payments_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (47, '2026_03_12_000044_create_ar_payment_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (48, '2026_03_12_000045_create_scan_invoice_outstandings_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (49, '2026_03_12_000046_create_scan_invoice_pending_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (50, '2026_03_12_000047_create_scan_invoice_returns_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (51, '2026_03_12_000048_create_scan_invoice_return_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (52, '2026_03_12_000049_create_scan_van_invoices_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (53, '2026_03_12_000050_create_scan_van_invoice_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (54, '2026_03_12_000051_create_pickup_authorities_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (55, '2026_03_12_000052_create_pickup_authority_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (56, '2026_03_12_000053_create_payment_remittances_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (57, '2026_03_12_000054_create_payment_remittance_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (58, '2026_03_12_000055_create_cash_denominations_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (59, '2026_03_12_000056_create_cashier_deposits_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (60, '2026_03_12_000057_create_cashier_switchings_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (61, '2026_03_12_000058_create_location_transfers_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (62, '2026_03_12_000059_create_location_transfer_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (63, '2026_03_12_000060_create_transfer_ins_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (64, '2026_03_12_000061_create_transfer_in_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (65, '2026_03_12_000062_create_transfer_outs_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (66, '2026_03_12_000063_create_transfer_out_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (67, '2026_03_12_000064_create_misc_stock_ins_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (68, '2026_03_12_000065_create_misc_stock_in_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (69, '2026_03_12_000066_create_misc_stock_outs_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (70, '2026_03_12_000067_create_misc_stock_out_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (71, '2026_03_12_000068_create_stock_adjustments_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (72, '2026_03_12_000069_create_damage_memos_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (73, '2026_03_12_000070_create_damage_memo_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (74, '2026_03_12_000071_create_damage_memo_details_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (75, '2026_03_12_000072_create_debit_memos_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (76, '2026_03_12_000073_create_debit_memo_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (77, '2026_03_12_000074_create_debit_memo_details_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (78, '2026_03_12_000075_create_purchase_orders_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (79, '2026_03_12_000076_create_purchase_order_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (80, '2026_03_12_000077_create_physical_inventories_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (81, '2026_03_12_000078_create_physical_inventory_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (82, '2026_03_12_000079_create_credit_notes_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (83, '2026_03_12_000080_create_item_histories_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (84, '2026_03_12_000081_create_customer_histories_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (85, '2026_03_12_000082_create_cost_histories_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (86, '2026_03_12_000083_create_supplier_histories_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (87, '2026_03_12_000084_create_sales_invoice_archives_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (88, '2026_03_12_000085_create_sales_invoice_item_extensions_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (89, '2026_03_13_080248_create_personal_access_tokens_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (90, '2026_03_22_000007_add_columns_to_credit_notes_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (91, '2026_03_22_000013_rename_abbreviated_columns_in_transaction_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (92, '2026_03_22_000015_widen_undersized_varchar_columns', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (93, '2026_03_26_000001_create_picklists_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (94, '2026_03_26_000002_create_picklist_lines_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (95, '2026_03_26_000003_create_picklist_scan_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (96, '2026_03_27_000003_create_audit_trails_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (97, '2026_03_28_000001_create_stock_adjustment_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (98, '2026_03_28_000002_create_van_loadings_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (99, '2026_03_28_000003_create_van_loading_lines_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (100, '2026_03_28_000004_create_van_loading_returns_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (101, '2026_04_08_000012_create_doc_statuses_and_link_header_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (102, '2026_04_08_000014_create_pay_statuses_and_link_header_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (103, '2026_04_08_000015_create_delivery_statuses_and_link_header_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (104, '2026_04_09_000002_create_movement_types_and_link_item_histories', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (105, '2026_04_09_000003_create_discount_tags_and_link_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (106, '2026_04_09_000006_add_is_active_to_users_and_import_archived_users', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (107, '2026_04_09_000007_convert_user_reference_columns_to_fk', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (108, '2026_04_09_000008_normalize_supplier_references', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (109, '2026_04_09_000009_normalize_salesman_references', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (110, '2026_04_09_000010_normalize_branch_references', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (111, '2026_04_09_000011_normalize_customer_group_references', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (112, '2026_04_09_000012_normalize_route_references', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (113, '2026_04_09_173219_make_legacy_doc_no_nullable_on_transaction_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (114, '2026_04_13_093030_add_missing_foreign_key_indexes_to_item_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (115, '2026_04_13_200000_add_missing_fk_indexes_to_header_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (116, '2026_04_13_210001_create_customer_value_cards_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (117, '2026_04_13_210002_create_value_points_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (118, '2026_04_13_210003_create_value_point_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (119, '2026_04_19_033520_add_performance_indexes_to_document_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (120, '2026_04_19_034947_add_tier2_and_composite_indexes_to_document_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (121, '2026_05_10_000001_create_servicing_orders_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (122, '2026_05_10_000002_create_servicing_order_lines_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (123, '2026_05_10_000003_add_scan_servicing_doc_statuses', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (124, '2026_05_29_000003_normalize_column_types', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (125, '2026_06_01_000001_create_team_leaders_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (126, '2026_06_01_000002_add_team_lead_id_to_warehouse_manifests', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (127, '2026_06_01_000003_add_team_lead_to_dispatch_clearings', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (128, '2026_06_01_000004_add_team_lead_to_picklists', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (129, '2026_06_02_000001_add_pickup_authority_id_to_credit_memos', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (130, '2026_06_04_000001_rename_credit_notes_to_return_credit_notes', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (131, '2026_06_04_000002_create_vendors_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (132, '2026_06_04_000003_create_deduction_natures_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (133, '2026_06_04_000004_create_vouchers_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (134, '2026_06_04_000005_create_voucher_deductions_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (135, '2026_06_04_000006_create_voucher_accounts_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (136, '2026_06_04_000007_create_voucher_adjustments_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (137, '2026_06_04_000008_create_credit_notes_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (138, '2026_06_04_000009_create_credit_note_items_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (139, '2026_06_04_000010_create_acc_banks_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (140, '2026_06_04_000011_create_acc_companies_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (141, '2026_06_04_000012_create_invoice_terms_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (142, '2026_06_04_000013_create_ap_deductions_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (143, '2026_06_04_000014_create_chart_accounts_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (144, '2026_06_04_000015_create_payees_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (145, '2026_06_04_000016_create_vendor_invoices_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (146, '2026_06_04_000017_create_delivery_entries_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (147, '2026_06_04_000018_create_delivery_infos_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (148, '2026_06_04_000019_create_journals_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (149, '2026_06_04_000020_create_journal_lines_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (150, '2026_06_04_000021_create_cn_locations_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (151, '2026_06_04_000022_create_sites_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (152, '2026_06_04_000023_create_principals_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (153, '2026_06_04_000024_create_programs_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (154, '2026_06_04_000025_create_cn_customers_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (155, '2026_06_06_000001_add_reason_columns_to_voucher_and_credit_note_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (156, '2026_06_06_000002_create_number_counters_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (157, '2026_06_10_000001_create_sms_ingestion_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (158, '2026_06_13_000002_add_doc_status_and_soft_deletes_to_warehouse_manifests', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (159, '2026_06_18_000002_create_cheques_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (160, '2026_06_18_000003_create_cheque_applications_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (161, '2026_06_20_000001_create_customer_discounts_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (162, '2026_06_23_000001_add_sms_bad_order_review', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (163, '2026_07_08_000001_create_roles_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (164, '2026_07_08_000002_create_permissions_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (165, '2026_07_08_000003_create_permission_role_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (166, '2026_07_08_000004_create_permission_user_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (167, '2026_07_08_000005_add_rbac_to_users_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (168, '2026_07_12_000001_preserve_legacy_keys_as_primary', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (169, '2026_07_17_000001_drop_scan_van_invoices_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (170, '2026_07_17_000002_collapse_picklist_delivery_status_into_doc_status', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (171, '2026_07_17_000003_drop_delivery_statuses', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (172, '2026_07_18_000001_drop_debit_memos_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (173, '2026_09_01_000001_add_code_to_discount_tags', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (174, '2026_09_02_000001_add_picker_to_servicing_orders', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (175, '2026_09_02_000002_create_item_types_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (176, '2026_09_06_000001_add_closed_doc_status', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (177, '2026_09_07_000001_add_deposit_entry_columns', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (178, '2026_09_07_000002_add_arp_verification_and_cheque_assignment', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (179, '2026_09_14_000001_create_dispatch_clearing_credit_notes_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (180, '2026_09_14_000002_add_supplier_to_transfer_documents', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (181, '2026_09_15_000001_add_source_to_credit_memos_and_scan_qty_to_damage_memo_items', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (182, '2026_10_20_000001_add_submission_key_to_order_slips', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (183, '2026_10_20_000002_add_stock_receiving_scan_fields', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (184, '2026_11_30_000001_add_sales_invoice_number_counter', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (185, '2026_12_08_000001_retire_web_backup_permissions', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (186, '2026_12_19_000001_track_ar_ledger_invoice_effects', 1);


--
-- Data for Name: misc_stock_in_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: misc_stock_ins; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: misc_stock_out_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: misc_stock_outs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: modules; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: movement_types; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (1, '202', 'Stock Receiving', '+', 10, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (2, '203', 'Return to Supplier', '-', 20, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (3, '206', 'Sales Invoice', '-', 30, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (4, '207', 'Customer Return', '+', 40, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (5, '209', 'Transfer In', '+', 50, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (6, '210', 'Transfer Out', '-', 60, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (7, '211', 'Location Transfer', '-', 70, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (8, '212', 'Physical Inventory Variance', NULL, 80, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (9, '217', 'Truck Sales Invoice', '+', 90, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (10, '220', 'Misc. Receiving', '+', 100, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (11, '229', 'Misc. Receiving (Unposted)', '-', 110, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (12, '307', 'Salesman Return', '+', 120, '2026-12-21 03:41:54', '2026-12-21 03:41:54');
INSERT INTO public.movement_types (id, code, name, default_sign, display_order, created_at, updated_at) VALUES (13, '310', 'Misc. Stock Out', '-', 130, '2026-12-21 03:41:54', '2026-12-21 03:41:54');


--
-- Data for Name: number_counters; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.number_counters (id, key, prefix, current_value, created_at, updated_at) VALUES (1, 'ap:voucher_no', NULL, 0, '2026-12-21 03:42:05', '2026-12-21 03:42:05');
INSERT INTO public.number_counters (id, key, prefix, current_value, created_at, updated_at) VALUES (2, 'ap:journal_no', NULL, 0, '2026-12-21 03:42:05', '2026-12-21 03:42:05');
INSERT INTO public.number_counters (id, key, prefix, current_value, created_at, updated_at) VALUES (3, 'ap:dummy', NULL, 0, '2026-12-21 03:42:05', '2026-12-21 03:42:05');
INSERT INTO public.number_counters (id, key, prefix, current_value, created_at, updated_at) VALUES (4, 'ap:voucher:expense', 'E-', 0, '2026-12-21 03:42:05', '2026-12-21 03:42:05');
INSERT INTO public.number_counters (id, key, prefix, current_value, created_at, updated_at) VALUES (5, 'ap:voucher:vendor', 'S-', 0, '2026-12-21 03:42:05', '2026-12-21 03:42:05');
INSERT INTO public.number_counters (id, key, prefix, current_value, created_at, updated_at) VALUES (6, 'sales:invoice_no', NULL, 0, '2026-12-21 03:42:06', '2026-12-21 03:42:06');


--
-- Data for Name: order_slip_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: order_slips; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: password_reset_tokens; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: pay_statuses; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.pay_statuses (id, name, display_order, created_at, updated_at) VALUES (1, 'UNPAID', 10, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.pay_statuses (id, name, display_order, created_at, updated_at) VALUES (2, 'UNCLAIMED', 20, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.pay_statuses (id, name, display_order, created_at, updated_at) VALUES (3, 'PAID', 30, '2026-12-21 03:41:53', '2026-12-21 03:41:53');
INSERT INTO public.pay_statuses (id, name, display_order, created_at, updated_at) VALUES (4, 'CLAIMED', 40, '2026-12-21 03:41:53', '2026-12-21 03:41:53');


--
-- Data for Name: payees; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: payment_remittance_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: payment_remittances; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: permission_role; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (127, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (129, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (130, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (131, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (133, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (134, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (135, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (137, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (138, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (139, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (141, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (142, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (143, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (145, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (146, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (147, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (148, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (149, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (150, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (151, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (152, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (153, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (154, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (155, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (156, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (157, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (158, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (159, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (160, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (161, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (162, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (163, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (164, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (165, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (166, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (167, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (168, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (169, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (170, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (171, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (172, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (173, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (174, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (175, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (176, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (177, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (178, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (179, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (180, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (181, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (182, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (183, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (184, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (185, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (186, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (187, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (188, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (189, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (190, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (191, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (192, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (193, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (194, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (195, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (196, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (197, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (198, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (199, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (200, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (201, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (202, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (203, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (204, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (205, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (206, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (207, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (208, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (209, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (210, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (211, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (212, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (213, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (214, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (215, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (216, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (217, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (218, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (219, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (220, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (221, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (222, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (223, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (224, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (225, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (226, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (227, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (228, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (229, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (230, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (231, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (232, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (233, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (234, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (236, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (237, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (238, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (239, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (240, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (241, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (242, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (243, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (244, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (245, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (246, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (247, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (248, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (249, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (250, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (251, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (252, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (255, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (256, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (258, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (259, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (260, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (262, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (263, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (264, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (265, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (266, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (267, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (268, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (269, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (270, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (272, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (273, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (274, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (275, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (276, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (277, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (278, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (279, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (280, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (281, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (282, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (283, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (284, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (285, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (286, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (287, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (288, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (289, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (290, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (291, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (292, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (293, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (294, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (295, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (296, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (297, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (298, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (299, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (300, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (301, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (302, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (303, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (304, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (305, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (306, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (307, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (308, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (309, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (310, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (311, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (312, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (313, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (314, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (315, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (316, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (317, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (318, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (319, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (320, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (321, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (322, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (323, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (324, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (325, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (326, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (327, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (328, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (329, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (330, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (331, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (332, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (333, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (334, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (335, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (336, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (337, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (338, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (339, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (340, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (341, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (342, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (343, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (344, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (345, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (346, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (347, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (348, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (349, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (350, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (351, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (352, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (353, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (354, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (355, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (356, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (357, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (358, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (359, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (360, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (361, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (362, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (363, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (5, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (10, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (11, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (15, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (16, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (20, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (24, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (28, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (32, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (36, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (40, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (44, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (48, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (52, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (56, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (60, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (64, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (68, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (72, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (76, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (80, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (84, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (88, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (92, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (96, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (100, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (104, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (108, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (112, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (116, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (120, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (382, 3);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (127, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (129, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (130, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (131, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (133, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (134, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (135, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (137, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (138, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (139, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (141, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (142, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (143, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (145, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (146, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (147, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (148, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (149, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (150, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (151, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (152, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (153, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (154, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (155, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (156, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (157, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (158, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (159, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (160, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (161, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (162, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (163, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (164, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (165, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (166, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (167, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (168, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (169, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (170, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (171, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (172, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (173, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (174, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (175, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (176, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (177, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (178, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (179, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (180, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (181, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (182, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (183, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (184, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (185, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (186, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (187, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (188, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (189, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (190, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (191, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (192, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (193, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (194, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (195, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (196, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (197, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (198, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (199, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (200, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (201, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (202, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (203, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (204, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (205, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (206, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (207, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (208, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (209, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (210, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (211, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (212, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (213, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (214, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (215, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (216, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (217, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (218, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (219, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (220, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (221, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (222, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (223, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (224, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (225, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (226, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (227, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (228, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (229, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (230, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (231, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (232, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (233, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (234, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (236, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (237, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (238, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (239, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (240, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (241, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (242, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (243, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (244, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (245, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (246, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (247, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (248, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (249, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (250, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (251, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (252, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (255, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (256, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (258, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (259, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (260, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (262, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (263, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (264, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (265, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (266, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (267, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (268, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (269, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (270, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (272, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (273, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (274, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (275, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (276, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (277, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (278, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (279, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (280, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (281, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (282, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (283, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (284, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (285, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (286, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (287, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (288, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (289, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (290, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (291, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (292, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (293, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (294, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (295, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (296, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (297, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (298, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (299, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (300, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (301, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (302, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (303, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (304, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (305, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (306, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (307, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (308, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (309, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (310, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (311, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (312, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (313, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (314, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (315, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (316, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (317, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (318, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (319, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (320, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (321, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (322, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (323, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (324, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (325, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (326, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (327, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (328, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (329, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (330, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (331, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (332, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (333, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (334, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (335, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (336, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (337, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (338, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (339, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (340, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (341, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (342, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (343, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (344, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (345, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (346, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (347, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (348, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (349, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (350, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (351, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (352, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (353, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (354, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (355, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (356, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (357, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (358, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (359, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (360, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (361, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (362, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (363, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (5, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (10, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (11, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (15, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (16, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (20, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (24, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (28, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (32, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (36, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (40, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (44, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (48, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (52, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (56, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (60, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (64, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (68, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (72, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (76, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (80, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (84, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (88, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (92, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (96, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (100, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (104, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (108, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (112, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (116, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (120, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (364, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (365, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (366, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (367, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (368, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (369, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (370, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (371, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (372, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (373, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (382, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (374, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (375, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (376, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (377, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (378, 4);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (2, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (3, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (4, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (5, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (7, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (8, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (9, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (10, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (11, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (12, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (13, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (14, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (15, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (16, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (17, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (18, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (19, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (20, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (21, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (22, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (23, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (24, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (25, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (26, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (27, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (28, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (29, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (30, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (31, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (32, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (33, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (34, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (35, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (36, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (37, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (38, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (39, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (40, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (41, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (42, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (43, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (44, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (45, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (46, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (47, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (48, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (49, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (50, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (51, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (52, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (53, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (54, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (55, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (56, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (57, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (58, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (59, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (60, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (61, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (62, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (63, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (64, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (65, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (66, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (67, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (68, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (69, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (70, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (71, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (72, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (73, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (74, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (75, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (76, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (77, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (78, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (79, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (80, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (81, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (82, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (83, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (84, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (85, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (86, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (87, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (88, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (89, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (90, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (91, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (92, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (93, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (94, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (95, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (96, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (97, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (98, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (99, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (100, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (101, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (102, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (103, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (104, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (105, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (106, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (107, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (108, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (109, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (110, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (111, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (112, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (113, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (114, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (115, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (116, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (117, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (118, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (119, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (120, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (121, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (122, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (123, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (127, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (129, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (130, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (131, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (133, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (134, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (135, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (137, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (138, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (139, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (141, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (142, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (143, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (145, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (146, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (147, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (148, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (149, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (150, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (151, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (152, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (153, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (154, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (155, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (156, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (157, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (158, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (159, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (160, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (161, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (162, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (163, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (164, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (165, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (166, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (167, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (168, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (169, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (170, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (171, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (172, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (173, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (174, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (175, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (176, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (177, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (178, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (179, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (180, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (181, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (182, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (183, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (184, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (185, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (186, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (187, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (188, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (189, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (190, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (191, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (192, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (193, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (194, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (195, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (196, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (197, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (198, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (199, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (200, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (201, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (202, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (203, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (204, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (205, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (206, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (207, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (208, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (209, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (210, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (211, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (212, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (213, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (214, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (215, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (216, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (217, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (218, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (219, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (220, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (221, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (222, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (223, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (224, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (225, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (226, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (227, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (228, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (229, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (230, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (231, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (232, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (233, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (234, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (236, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (237, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (238, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (239, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (240, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (241, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (242, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (243, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (244, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (245, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (246, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (247, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (248, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (249, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (250, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (251, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (252, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (255, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (256, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (258, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (259, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (260, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (262, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (263, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (264, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (265, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (266, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (267, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (268, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (269, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (270, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (272, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (273, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (274, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (275, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (276, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (277, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (278, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (279, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (280, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (281, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (282, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (283, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (284, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (285, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (286, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (287, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (288, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (289, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (290, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (291, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (292, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (293, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (294, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (295, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (296, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (297, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (298, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (299, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (300, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (301, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (302, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (303, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (304, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (305, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (306, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (307, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (308, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (309, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (310, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (311, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (312, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (313, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (314, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (315, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (316, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (317, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (318, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (319, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (320, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (321, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (322, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (323, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (324, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (325, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (326, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (327, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (328, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (329, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (330, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (331, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (332, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (333, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (334, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (335, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (336, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (337, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (338, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (339, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (340, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (341, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (342, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (343, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (344, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (345, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (346, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (347, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (348, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (349, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (350, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (351, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (352, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (353, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (354, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (355, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (356, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (357, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (358, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (359, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (360, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (361, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (362, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (363, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 5);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (149, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (153, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (159, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (163, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (170, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (174, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (179, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (183, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (187, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (191, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (195, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (199, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (203, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (207, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (211, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (215, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (219, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (223, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (227, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (231, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (239, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (244, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (248, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (265, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (275, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (283, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (287, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (293, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (297, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (302, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (306, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (312, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (316, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (320, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (324, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (327, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (331, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (335, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (339, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (347, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (351, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (355, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (359, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (11, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (16, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (20, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (24, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (28, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (32, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (36, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (40, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (44, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (48, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (52, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (56, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (60, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (64, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (68, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (72, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (76, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (80, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (84, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (88, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (92, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (96, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (100, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (104, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (108, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (112, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (116, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (120, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 6);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (293, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (294, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (295, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (296, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (297, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (298, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (299, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (300, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (301, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (302, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (303, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (304, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (305, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (306, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (307, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (308, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (309, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (310, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (311, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (312, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (313, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (314, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (315, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (316, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (317, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (318, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (319, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (335, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (336, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (337, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (338, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (339, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (340, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (341, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (342, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (343, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (344, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (345, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (346, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (320, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (321, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (322, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (323, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (324, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (325, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (326, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (355, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (356, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (357, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (358, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (359, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (360, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (361, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (362, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (363, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (347, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (348, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (349, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (350, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (351, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (352, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (353, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (354, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (382, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 7);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (283, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (284, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (285, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (286, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (287, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (288, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (289, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (290, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (291, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (292, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (255, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (256, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (258, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (259, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (260, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (262, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (263, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (264, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (265, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (266, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (267, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (268, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (269, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (270, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (179, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (180, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (181, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (182, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (183, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (184, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (185, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (186, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (187, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (188, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (189, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (190, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (191, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (192, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (193, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (194, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (195, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (196, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (197, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (198, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (199, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (200, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (201, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (202, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (219, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (220, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (221, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (222, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (223, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (224, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (225, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (226, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (227, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (228, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (229, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (230, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (231, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (232, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (233, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (234, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (133, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (134, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (137, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (141, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (142, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (145, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (129, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 8);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (129, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (133, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (134, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (137, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (141, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (142, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (145, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 9);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (129, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (133, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (134, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (137, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (141, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (142, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (145, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (302, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (303, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (304, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (306, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (307, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (312, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (313, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (314, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (316, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (317, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (320, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (321, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (322, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (324, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (325, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (335, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (336, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (337, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (339, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (340, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 10);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (236, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (237, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (239, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (272, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (273, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (275, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (255, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 11);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (125, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (126, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (127, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (128, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (129, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (130, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (131, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (132, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (133, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (134, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (135, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (136, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (137, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (138, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (139, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (141, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (142, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (143, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (144, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (145, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (146, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (147, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (148, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (149, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (150, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (151, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (152, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (153, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (154, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (155, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (156, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (157, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (158, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (159, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (160, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (161, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (162, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (163, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (164, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (165, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (166, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (167, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (168, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (169, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (170, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (171, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (172, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (173, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (174, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (175, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (176, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (177, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (178, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (179, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (180, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (181, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (182, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (183, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (184, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (185, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (186, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (187, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (188, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (189, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (190, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (191, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (192, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (193, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (194, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (195, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (196, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (197, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (198, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (199, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (200, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (201, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (202, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (203, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (204, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (205, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (206, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (207, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (208, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (209, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (210, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (211, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (212, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (213, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (214, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (215, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (216, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (217, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (218, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (219, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (220, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (221, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (222, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (223, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (224, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (225, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (226, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (227, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (228, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (229, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (230, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (231, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (232, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (233, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (234, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (236, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (237, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (238, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (239, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (240, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (241, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (242, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (243, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (244, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (245, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (246, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (247, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (248, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (249, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (250, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (251, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (252, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (255, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (256, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (258, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (259, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (260, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (262, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (263, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (264, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (265, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (266, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (267, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (268, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (269, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (270, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (272, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (273, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (274, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (275, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (276, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (277, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (278, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (279, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (280, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (281, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (282, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (283, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (284, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (285, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (286, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (287, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (288, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (289, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (290, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (291, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (292, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (293, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (297, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (302, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (306, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (312, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (316, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (320, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (324, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (327, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (331, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (335, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (339, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (347, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (351, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (355, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (359, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (5, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (6, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (10, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (11, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (15, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (16, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (20, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (24, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (28, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (32, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (36, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (40, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (44, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (48, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (52, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (56, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (60, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (64, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (68, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (72, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (76, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (80, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (84, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (88, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (92, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (96, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (100, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (104, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (108, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (112, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (116, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (120, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (383, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (384, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (385, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (386, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (389, 12);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (178, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (159, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (243, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (282, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (270, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (148, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (149, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (158, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (170, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (171, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (172, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (219, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (220, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (221, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (387, 13);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (170, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (178, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (235, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (237, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (243, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (271, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (273, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (282, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (261, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (270, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (140, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (148, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (149, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (158, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (253, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (254, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (257, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (124, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (1, 14);
INSERT INTO public.permission_role (permission_id, role_id) VALUES (388, 14);


--
-- Data for Name: permission_user; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: permissions; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (1, 'items.view', 'items', 'view', 'Maintenance', 'View — Items', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (2, 'items.create', 'items', 'create', 'Maintenance', 'Create — Items', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (3, 'items.edit', 'items', 'edit', 'Maintenance', 'Edit — Items', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (4, 'items.delete', 'items', 'delete', 'Maintenance', 'Delete — Items', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (5, 'items.print', 'items', 'print', 'Maintenance', 'Print — Items', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (6, 'customers.view', 'customers', 'view', 'Maintenance', 'View — Customers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (7, 'customers.create', 'customers', 'create', 'Maintenance', 'Create — Customers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (8, 'customers.edit', 'customers', 'edit', 'Maintenance', 'Edit — Customers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (9, 'customers.delete', 'customers', 'delete', 'Maintenance', 'Delete — Customers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (10, 'customers.print', 'customers', 'print', 'Maintenance', 'Print — Customers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (11, 'suppliers.view', 'suppliers', 'view', 'Maintenance', 'View — Suppliers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (12, 'suppliers.create', 'suppliers', 'create', 'Maintenance', 'Create — Suppliers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (13, 'suppliers.edit', 'suppliers', 'edit', 'Maintenance', 'Edit — Suppliers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (14, 'suppliers.delete', 'suppliers', 'delete', 'Maintenance', 'Delete — Suppliers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (15, 'suppliers.print', 'suppliers', 'print', 'Maintenance', 'Print — Suppliers', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (16, 'customer-types.view', 'customer-types', 'view', 'Maintenance', 'View — Customer Types', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (17, 'customer-types.create', 'customer-types', 'create', 'Maintenance', 'Create — Customer Types', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (18, 'customer-types.edit', 'customer-types', 'edit', 'Maintenance', 'Edit — Customer Types', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (19, 'customer-types.delete', 'customer-types', 'delete', 'Maintenance', 'Delete — Customer Types', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (20, 'customer-groups.view', 'customer-groups', 'view', 'Maintenance', 'View — Customer Groups', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (21, 'customer-groups.create', 'customer-groups', 'create', 'Maintenance', 'Create — Customer Groups', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (22, 'customer-groups.edit', 'customer-groups', 'edit', 'Maintenance', 'Edit — Customer Groups', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (23, 'customer-groups.delete', 'customer-groups', 'delete', 'Maintenance', 'Delete — Customer Groups', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (24, 'customer-discounts.view', 'customer-discounts', 'view', 'Maintenance', 'View — Customer Discounts', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (25, 'customer-discounts.create', 'customer-discounts', 'create', 'Maintenance', 'Create — Customer Discounts', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (26, 'customer-discounts.edit', 'customer-discounts', 'edit', 'Maintenance', 'Edit — Customer Discounts', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (27, 'customer-discounts.delete', 'customer-discounts', 'delete', 'Maintenance', 'Delete — Customer Discounts', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (28, 'customer-value-cards.view', 'customer-value-cards', 'view', 'Maintenance', 'View — Customer Value Cards', '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (29, 'customer-value-cards.create', 'customer-value-cards', 'create', 'Maintenance', 'Create — Customer Value Cards', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (30, 'customer-value-cards.edit', 'customer-value-cards', 'edit', 'Maintenance', 'Edit — Customer Value Cards', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (31, 'customer-value-cards.delete', 'customer-value-cards', 'delete', 'Maintenance', 'Delete — Customer Value Cards', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (32, 'areas.view', 'areas', 'view', 'Maintenance', 'View — Areas', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (33, 'areas.create', 'areas', 'create', 'Maintenance', 'Create — Areas', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (34, 'areas.edit', 'areas', 'edit', 'Maintenance', 'Edit — Areas', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (35, 'areas.delete', 'areas', 'delete', 'Maintenance', 'Delete — Areas', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (36, 'routes.view', 'routes', 'view', 'Maintenance', 'View — Routes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (37, 'routes.create', 'routes', 'create', 'Maintenance', 'Create — Routes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (38, 'routes.edit', 'routes', 'edit', 'Maintenance', 'Edit — Routes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (39, 'routes.delete', 'routes', 'delete', 'Maintenance', 'Delete — Routes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (40, 'departments.view', 'departments', 'view', 'Maintenance', 'View — Departments', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (41, 'departments.create', 'departments', 'create', 'Maintenance', 'Create — Departments', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (42, 'departments.edit', 'departments', 'edit', 'Maintenance', 'Edit — Departments', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (43, 'departments.delete', 'departments', 'delete', 'Maintenance', 'Delete — Departments', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (44, 'classifications.view', 'classifications', 'view', 'Maintenance', 'View — Classifications', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (45, 'classifications.create', 'classifications', 'create', 'Maintenance', 'Create — Classifications', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (46, 'classifications.edit', 'classifications', 'edit', 'Maintenance', 'Edit — Classifications', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (47, 'classifications.delete', 'classifications', 'delete', 'Maintenance', 'Delete — Classifications', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (48, 'categories.view', 'categories', 'view', 'Maintenance', 'View — Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (49, 'categories.create', 'categories', 'create', 'Maintenance', 'Create — Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (50, 'categories.edit', 'categories', 'edit', 'Maintenance', 'Edit — Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (51, 'categories.delete', 'categories', 'delete', 'Maintenance', 'Delete — Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (52, 'sub-categories.view', 'sub-categories', 'view', 'Maintenance', 'View — Sub Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (53, 'sub-categories.create', 'sub-categories', 'create', 'Maintenance', 'Create — Sub Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (54, 'sub-categories.edit', 'sub-categories', 'edit', 'Maintenance', 'Edit — Sub Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (55, 'sub-categories.delete', 'sub-categories', 'delete', 'Maintenance', 'Delete — Sub Categories', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (56, 'units-of-measure.view', 'units-of-measure', 'view', 'Maintenance', 'View — Units Of Measure', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (57, 'units-of-measure.create', 'units-of-measure', 'create', 'Maintenance', 'Create — Units Of Measure', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (58, 'units-of-measure.edit', 'units-of-measure', 'edit', 'Maintenance', 'Edit — Units Of Measure', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (59, 'units-of-measure.delete', 'units-of-measure', 'delete', 'Maintenance', 'Delete — Units Of Measure', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (60, 'bad-order-types.view', 'bad-order-types', 'view', 'Maintenance', 'View — Bad Order Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (61, 'bad-order-types.create', 'bad-order-types', 'create', 'Maintenance', 'Create — Bad Order Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (62, 'bad-order-types.edit', 'bad-order-types', 'edit', 'Maintenance', 'Edit — Bad Order Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (63, 'bad-order-types.delete', 'bad-order-types', 'delete', 'Maintenance', 'Delete — Bad Order Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (64, 'item-types.view', 'item-types', 'view', 'Maintenance', 'View — Item Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (65, 'item-types.create', 'item-types', 'create', 'Maintenance', 'Create — Item Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (66, 'item-types.edit', 'item-types', 'edit', 'Maintenance', 'Edit — Item Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (67, 'item-types.delete', 'item-types', 'delete', 'Maintenance', 'Delete — Item Types', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (68, 'branches.view', 'branches', 'view', 'Maintenance', 'View — Branches', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (69, 'branches.create', 'branches', 'create', 'Maintenance', 'Create — Branches', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (70, 'branches.edit', 'branches', 'edit', 'Maintenance', 'Edit — Branches', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (71, 'branches.delete', 'branches', 'delete', 'Maintenance', 'Delete — Branches', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (72, 'vehicles.view', 'vehicles', 'view', 'Maintenance', 'View — Vehicles', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (73, 'vehicles.create', 'vehicles', 'create', 'Maintenance', 'Create — Vehicles', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (74, 'vehicles.edit', 'vehicles', 'edit', 'Maintenance', 'Edit — Vehicles', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (75, 'vehicles.delete', 'vehicles', 'delete', 'Maintenance', 'Delete — Vehicles', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (76, 'salesman-groups.view', 'salesman-groups', 'view', 'Maintenance', 'View — Salesman Groups', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (77, 'salesman-groups.create', 'salesman-groups', 'create', 'Maintenance', 'Create — Salesman Groups', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (78, 'salesman-groups.edit', 'salesman-groups', 'edit', 'Maintenance', 'Edit — Salesman Groups', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (79, 'salesman-groups.delete', 'salesman-groups', 'delete', 'Maintenance', 'Delete — Salesman Groups', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (80, 'salesmen.view', 'salesmen', 'view', 'Maintenance', 'View — Salesmen', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (81, 'salesmen.create', 'salesmen', 'create', 'Maintenance', 'Create — Salesmen', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (82, 'salesmen.edit', 'salesmen', 'edit', 'Maintenance', 'Edit — Salesmen', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (83, 'salesmen.delete', 'salesmen', 'delete', 'Maintenance', 'Delete — Salesmen', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (84, 'salesman-phones.view', 'salesman-phones', 'view', 'Maintenance', 'View — Salesman Phones', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (85, 'salesman-phones.create', 'salesman-phones', 'create', 'Maintenance', 'Create — Salesman Phones', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (86, 'salesman-phones.edit', 'salesman-phones', 'edit', 'Maintenance', 'Edit — Salesman Phones', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (87, 'salesman-phones.delete', 'salesman-phones', 'delete', 'Maintenance', 'Delete — Salesman Phones', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (88, 'team-leaders.view', 'team-leaders', 'view', 'Maintenance', 'View — Team Leaders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (89, 'team-leaders.create', 'team-leaders', 'create', 'Maintenance', 'Create — Team Leaders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (90, 'team-leaders.edit', 'team-leaders', 'edit', 'Maintenance', 'Edit — Team Leaders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (91, 'team-leaders.delete', 'team-leaders', 'delete', 'Maintenance', 'Delete — Team Leaders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (92, 'ar-codes.view', 'ar-codes', 'view', 'Maintenance', 'View — Ar Codes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (93, 'ar-codes.create', 'ar-codes', 'create', 'Maintenance', 'Create — Ar Codes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (94, 'ar-codes.edit', 'ar-codes', 'edit', 'Maintenance', 'Edit — Ar Codes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (95, 'ar-codes.delete', 'ar-codes', 'delete', 'Maintenance', 'Delete — Ar Codes', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (96, 'companies.view', 'companies', 'view', 'Maintenance', 'View — Companies', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (97, 'companies.create', 'companies', 'create', 'Maintenance', 'Create — Companies', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (98, 'companies.edit', 'companies', 'edit', 'Maintenance', 'Edit — Companies', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (99, 'companies.delete', 'companies', 'delete', 'Maintenance', 'Delete — Companies', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (100, 'banks.view', 'banks', 'view', 'Maintenance', 'View — Banks', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (101, 'banks.create', 'banks', 'create', 'Maintenance', 'Create — Banks', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (102, 'banks.edit', 'banks', 'edit', 'Maintenance', 'Edit — Banks', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (103, 'banks.delete', 'banks', 'delete', 'Maintenance', 'Delete — Banks', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (104, 'depository-accounts.view', 'depository-accounts', 'view', 'Maintenance', 'View — Depository Accounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (105, 'depository-accounts.create', 'depository-accounts', 'create', 'Maintenance', 'Create — Depository Accounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (106, 'depository-accounts.edit', 'depository-accounts', 'edit', 'Maintenance', 'Edit — Depository Accounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (107, 'depository-accounts.delete', 'depository-accounts', 'delete', 'Maintenance', 'Delete — Depository Accounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (108, 'discounts.view', 'discounts', 'view', 'Maintenance', 'View — Discounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (109, 'discounts.create', 'discounts', 'create', 'Maintenance', 'Create — Discounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (110, 'discounts.edit', 'discounts', 'edit', 'Maintenance', 'Edit — Discounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (111, 'discounts.delete', 'discounts', 'delete', 'Maintenance', 'Delete — Discounts', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (112, 'add-ons.view', 'add-ons', 'view', 'Maintenance', 'View — Add Ons', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (113, 'add-ons.create', 'add-ons', 'create', 'Maintenance', 'Create — Add Ons', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (114, 'add-ons.edit', 'add-ons', 'edit', 'Maintenance', 'Edit — Add Ons', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (115, 'add-ons.delete', 'add-ons', 'delete', 'Maintenance', 'Delete — Add Ons', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (116, 'rounding-rules.view', 'rounding-rules', 'view', 'Maintenance', 'View — Rounding Rules', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (117, 'rounding-rules.create', 'rounding-rules', 'create', 'Maintenance', 'Create — Rounding Rules', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (118, 'rounding-rules.edit', 'rounding-rules', 'edit', 'Maintenance', 'Edit — Rounding Rules', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (119, 'rounding-rules.delete', 'rounding-rules', 'delete', 'Maintenance', 'Delete — Rounding Rules', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (120, 'stock-locations.view', 'stock-locations', 'view', 'Maintenance', 'View — Stock Locations', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (121, 'stock-locations.create', 'stock-locations', 'create', 'Maintenance', 'Create — Stock Locations', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (122, 'stock-locations.edit', 'stock-locations', 'edit', 'Maintenance', 'Edit — Stock Locations', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (123, 'stock-locations.delete', 'stock-locations', 'delete', 'Maintenance', 'Delete — Stock Locations', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (124, 'order-slips.view', 'order-slips', 'view', 'Transaction', 'View — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (125, 'order-slips.create', 'order-slips', 'create', 'Transaction', 'Create — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (126, 'order-slips.edit', 'order-slips', 'edit', 'Transaction', 'Edit — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (127, 'order-slips.delete', 'order-slips', 'delete', 'Transaction', 'Delete — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (128, 'order-slips.print', 'order-slips', 'print', 'Transaction', 'Print — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (129, 'order-slips.post', 'order-slips', 'post', 'Transaction', 'Post — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (130, 'order-slips.unpost', 'order-slips', 'unpost', 'Transaction', 'Unpost — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (131, 'order-slips.cancel', 'order-slips', 'cancel', 'Transaction', 'Cancel — Order Slips', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (132, 'sales-invoices.view', 'sales-invoices', 'view', 'Transaction', 'View — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (133, 'sales-invoices.create', 'sales-invoices', 'create', 'Transaction', 'Create — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (134, 'sales-invoices.edit', 'sales-invoices', 'edit', 'Transaction', 'Edit — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (135, 'sales-invoices.delete', 'sales-invoices', 'delete', 'Transaction', 'Delete — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (136, 'sales-invoices.print', 'sales-invoices', 'print', 'Transaction', 'Print — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (137, 'sales-invoices.post', 'sales-invoices', 'post', 'Transaction', 'Post — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (138, 'sales-invoices.unpost', 'sales-invoices', 'unpost', 'Transaction', 'Unpost — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (139, 'sales-invoices.cancel', 'sales-invoices', 'cancel', 'Transaction', 'Cancel — Sales Invoices', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (140, 'credit-memos.view', 'credit-memos', 'view', 'Transaction', 'View — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (141, 'credit-memos.create', 'credit-memos', 'create', 'Transaction', 'Create — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (142, 'credit-memos.edit', 'credit-memos', 'edit', 'Transaction', 'Edit — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (143, 'credit-memos.delete', 'credit-memos', 'delete', 'Transaction', 'Delete — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (144, 'credit-memos.print', 'credit-memos', 'print', 'Transaction', 'Print — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (145, 'credit-memos.post', 'credit-memos', 'post', 'Transaction', 'Post — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (146, 'credit-memos.unpost', 'credit-memos', 'unpost', 'Transaction', 'Unpost — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (147, 'credit-memos.cancel', 'credit-memos', 'cancel', 'Transaction', 'Cancel — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (148, 'credit-memos.scan', 'credit-memos', 'scan', 'Transaction', 'Scan — Credit Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (149, 'damage-memos.view', 'damage-memos', 'view', 'Transaction', 'View — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (150, 'damage-memos.create', 'damage-memos', 'create', 'Transaction', 'Create — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (151, 'damage-memos.edit', 'damage-memos', 'edit', 'Transaction', 'Edit — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (152, 'damage-memos.delete', 'damage-memos', 'delete', 'Transaction', 'Delete — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (153, 'damage-memos.print', 'damage-memos', 'print', 'Transaction', 'Print — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (154, 'damage-memos.post', 'damage-memos', 'post', 'Transaction', 'Post — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (155, 'damage-memos.unpost', 'damage-memos', 'unpost', 'Transaction', 'Unpost — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (156, 'damage-memos.cancel', 'damage-memos', 'cancel', 'Transaction', 'Cancel — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (157, 'damage-memos.claim', 'damage-memos', 'claim', 'Transaction', 'Claim — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (158, 'damage-memos.scan', 'damage-memos', 'scan', 'Transaction', 'Scan — Damage Memos', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (159, 'purchase-orders.view', 'purchase-orders', 'view', 'Transaction', 'View — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (160, 'purchase-orders.create', 'purchase-orders', 'create', 'Transaction', 'Create — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (161, 'purchase-orders.edit', 'purchase-orders', 'edit', 'Transaction', 'Edit — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (162, 'purchase-orders.delete', 'purchase-orders', 'delete', 'Transaction', 'Delete — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (163, 'purchase-orders.print', 'purchase-orders', 'print', 'Transaction', 'Print — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (164, 'purchase-orders.post', 'purchase-orders', 'post', 'Transaction', 'Post — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (165, 'purchase-orders.unpost', 'purchase-orders', 'unpost', 'Transaction', 'Unpost — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (166, 'purchase-orders.cancel', 'purchase-orders', 'cancel', 'Transaction', 'Cancel — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (167, 'purchase-orders.close', 'purchase-orders', 'close', 'Transaction', 'Close — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (168, 'purchase-orders.reopen', 'purchase-orders', 'reopen', 'Transaction', 'Reopen — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (169, 'purchase-orders.suggested', 'purchase-orders', 'suggested', 'Transaction', 'Suggested — Purchase Orders', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (170, 'stock-receivings.view', 'stock-receivings', 'view', 'Transaction', 'View — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (171, 'stock-receivings.create', 'stock-receivings', 'create', 'Transaction', 'Create — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (172, 'stock-receivings.edit', 'stock-receivings', 'edit', 'Transaction', 'Edit — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (173, 'stock-receivings.delete', 'stock-receivings', 'delete', 'Transaction', 'Delete — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (174, 'stock-receivings.print', 'stock-receivings', 'print', 'Transaction', 'Print — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (175, 'stock-receivings.post', 'stock-receivings', 'post', 'Transaction', 'Post — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (176, 'stock-receivings.unpost', 'stock-receivings', 'unpost', 'Transaction', 'Unpost — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (177, 'stock-receivings.cancel', 'stock-receivings', 'cancel', 'Transaction', 'Cancel — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (178, 'stock-receivings.scan', 'stock-receivings', 'scan', 'Transaction', 'Scan — Stock Receivings', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (179, 'transfer-ins.view', 'transfer-ins', 'view', 'Transaction', 'View — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (180, 'transfer-ins.create', 'transfer-ins', 'create', 'Transaction', 'Create — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (181, 'transfer-ins.edit', 'transfer-ins', 'edit', 'Transaction', 'Edit — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (182, 'transfer-ins.delete', 'transfer-ins', 'delete', 'Transaction', 'Delete — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (183, 'transfer-ins.print', 'transfer-ins', 'print', 'Transaction', 'Print — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (184, 'transfer-ins.post', 'transfer-ins', 'post', 'Transaction', 'Post — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (185, 'transfer-ins.unpost', 'transfer-ins', 'unpost', 'Transaction', 'Unpost — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (186, 'transfer-ins.cancel', 'transfer-ins', 'cancel', 'Transaction', 'Cancel — Transfer Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (187, 'transfer-outs.view', 'transfer-outs', 'view', 'Transaction', 'View — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (188, 'transfer-outs.create', 'transfer-outs', 'create', 'Transaction', 'Create — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (189, 'transfer-outs.edit', 'transfer-outs', 'edit', 'Transaction', 'Edit — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (190, 'transfer-outs.delete', 'transfer-outs', 'delete', 'Transaction', 'Delete — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (191, 'transfer-outs.print', 'transfer-outs', 'print', 'Transaction', 'Print — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (192, 'transfer-outs.post', 'transfer-outs', 'post', 'Transaction', 'Post — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (193, 'transfer-outs.unpost', 'transfer-outs', 'unpost', 'Transaction', 'Unpost — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (194, 'transfer-outs.cancel', 'transfer-outs', 'cancel', 'Transaction', 'Cancel — Transfer Outs', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (195, 'location-transfers.view', 'location-transfers', 'view', 'Transaction', 'View — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (196, 'location-transfers.create', 'location-transfers', 'create', 'Transaction', 'Create — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (197, 'location-transfers.edit', 'location-transfers', 'edit', 'Transaction', 'Edit — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (198, 'location-transfers.delete', 'location-transfers', 'delete', 'Transaction', 'Delete — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (199, 'location-transfers.print', 'location-transfers', 'print', 'Transaction', 'Print — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (200, 'location-transfers.post', 'location-transfers', 'post', 'Transaction', 'Post — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (201, 'location-transfers.unpost', 'location-transfers', 'unpost', 'Transaction', 'Unpost — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (202, 'location-transfers.cancel', 'location-transfers', 'cancel', 'Transaction', 'Cancel — Location Transfers', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (203, 'misc-stock-ins.view', 'misc-stock-ins', 'view', 'Transaction', 'View — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (204, 'misc-stock-ins.create', 'misc-stock-ins', 'create', 'Transaction', 'Create — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (205, 'misc-stock-ins.edit', 'misc-stock-ins', 'edit', 'Transaction', 'Edit — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (206, 'misc-stock-ins.delete', 'misc-stock-ins', 'delete', 'Transaction', 'Delete — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (207, 'misc-stock-ins.print', 'misc-stock-ins', 'print', 'Transaction', 'Print — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (208, 'misc-stock-ins.post', 'misc-stock-ins', 'post', 'Transaction', 'Post — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (209, 'misc-stock-ins.unpost', 'misc-stock-ins', 'unpost', 'Transaction', 'Unpost — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (210, 'misc-stock-ins.cancel', 'misc-stock-ins', 'cancel', 'Transaction', 'Cancel — Misc Stock Ins', '2026-12-21 03:42:07', '2026-12-21 03:42:07');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (211, 'misc-stock-outs.view', 'misc-stock-outs', 'view', 'Transaction', 'View — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (212, 'misc-stock-outs.create', 'misc-stock-outs', 'create', 'Transaction', 'Create — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (213, 'misc-stock-outs.edit', 'misc-stock-outs', 'edit', 'Transaction', 'Edit — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (214, 'misc-stock-outs.delete', 'misc-stock-outs', 'delete', 'Transaction', 'Delete — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (215, 'misc-stock-outs.print', 'misc-stock-outs', 'print', 'Transaction', 'Print — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (216, 'misc-stock-outs.post', 'misc-stock-outs', 'post', 'Transaction', 'Post — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (217, 'misc-stock-outs.unpost', 'misc-stock-outs', 'unpost', 'Transaction', 'Unpost — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (218, 'misc-stock-outs.cancel', 'misc-stock-outs', 'cancel', 'Transaction', 'Cancel — Misc Stock Outs', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (219, 'physical-inventories.view', 'physical-inventories', 'view', 'Transaction', 'View — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (220, 'physical-inventories.create', 'physical-inventories', 'create', 'Transaction', 'Create — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (221, 'physical-inventories.edit', 'physical-inventories', 'edit', 'Transaction', 'Edit — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (222, 'physical-inventories.delete', 'physical-inventories', 'delete', 'Transaction', 'Delete — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (223, 'physical-inventories.print', 'physical-inventories', 'print', 'Transaction', 'Print — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (224, 'physical-inventories.post', 'physical-inventories', 'post', 'Transaction', 'Post — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (225, 'physical-inventories.unpost', 'physical-inventories', 'unpost', 'Transaction', 'Unpost — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (226, 'physical-inventories.cancel', 'physical-inventories', 'cancel', 'Transaction', 'Cancel — Physical Inventories', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (227, 'stock-adjustments.view', 'stock-adjustments', 'view', 'Transaction', 'View — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (228, 'stock-adjustments.create', 'stock-adjustments', 'create', 'Transaction', 'Create — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (229, 'stock-adjustments.edit', 'stock-adjustments', 'edit', 'Transaction', 'Edit — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (230, 'stock-adjustments.delete', 'stock-adjustments', 'delete', 'Transaction', 'Delete — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (231, 'stock-adjustments.print', 'stock-adjustments', 'print', 'Transaction', 'Print — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (232, 'stock-adjustments.post', 'stock-adjustments', 'post', 'Transaction', 'Post — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (233, 'stock-adjustments.unpost', 'stock-adjustments', 'unpost', 'Transaction', 'Unpost — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (234, 'stock-adjustments.cancel', 'stock-adjustments', 'cancel', 'Transaction', 'Cancel — Stock Adjustments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (235, 'picklists.view', 'picklists', 'view', 'Transaction', 'View — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (236, 'picklists.create', 'picklists', 'create', 'Transaction', 'Create — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (237, 'picklists.edit', 'picklists', 'edit', 'Transaction', 'Edit — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (238, 'picklists.delete', 'picklists', 'delete', 'Transaction', 'Delete — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (239, 'picklists.print', 'picklists', 'print', 'Transaction', 'Print — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (240, 'picklists.post', 'picklists', 'post', 'Transaction', 'Post — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (241, 'picklists.unpost', 'picklists', 'unpost', 'Transaction', 'Unpost — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (242, 'picklists.cancel', 'picklists', 'cancel', 'Transaction', 'Cancel — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (243, 'picklists.scan', 'picklists', 'scan', 'Transaction', 'Scan — Picklists', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (244, 'pickup-authorities.view', 'pickup-authorities', 'view', 'Transaction', 'View — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (245, 'pickup-authorities.create', 'pickup-authorities', 'create', 'Transaction', 'Create — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (246, 'pickup-authorities.edit', 'pickup-authorities', 'edit', 'Transaction', 'Edit — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (247, 'pickup-authorities.delete', 'pickup-authorities', 'delete', 'Transaction', 'Delete — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (307, 'ar-payments.post', 'ar-payments', 'post', 'Accounting', 'Post — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (248, 'pickup-authorities.print', 'pickup-authorities', 'print', 'Transaction', 'Print — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (249, 'pickup-authorities.post', 'pickup-authorities', 'post', 'Transaction', 'Post — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (250, 'pickup-authorities.unpost', 'pickup-authorities', 'unpost', 'Transaction', 'Unpost — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (251, 'pickup-authorities.cancel', 'pickup-authorities', 'cancel', 'Transaction', 'Cancel — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (252, 'pickup-authorities.claim', 'pickup-authorities', 'claim', 'Transaction', 'Claim — Pickup Authorities', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (253, 'warehouse-manifests.view', 'warehouse-manifests', 'view', 'Transaction', 'View — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (254, 'warehouse-manifests.create', 'warehouse-manifests', 'create', 'Transaction', 'Create — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (255, 'warehouse-manifests.edit', 'warehouse-manifests', 'edit', 'Transaction', 'Edit — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (256, 'warehouse-manifests.delete', 'warehouse-manifests', 'delete', 'Transaction', 'Delete — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (257, 'warehouse-manifests.print', 'warehouse-manifests', 'print', 'Transaction', 'Print — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (258, 'warehouse-manifests.post', 'warehouse-manifests', 'post', 'Transaction', 'Post — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (259, 'warehouse-manifests.unpost', 'warehouse-manifests', 'unpost', 'Transaction', 'Unpost — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (260, 'warehouse-manifests.cancel', 'warehouse-manifests', 'cancel', 'Transaction', 'Cancel — Warehouse Manifests', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (261, 'van-loadings.view', 'van-loadings', 'view', 'Transaction', 'View — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (262, 'van-loadings.create', 'van-loadings', 'create', 'Transaction', 'Create — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (263, 'van-loadings.edit', 'van-loadings', 'edit', 'Transaction', 'Edit — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (264, 'van-loadings.delete', 'van-loadings', 'delete', 'Transaction', 'Delete — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (265, 'van-loadings.print', 'van-loadings', 'print', 'Transaction', 'Print — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (266, 'van-loadings.post', 'van-loadings', 'post', 'Transaction', 'Post — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (267, 'van-loadings.unpost', 'van-loadings', 'unpost', 'Transaction', 'Unpost — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (268, 'van-loadings.cancel', 'van-loadings', 'cancel', 'Transaction', 'Cancel — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (269, 'van-loadings.release', 'van-loadings', 'release', 'Transaction', 'Release — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (270, 'van-loadings.scan', 'van-loadings', 'scan', 'Transaction', 'Scan — Van Loadings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (271, 'servicing-orders.view', 'servicing-orders', 'view', 'Transaction', 'View — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (272, 'servicing-orders.create', 'servicing-orders', 'create', 'Transaction', 'Create — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (273, 'servicing-orders.edit', 'servicing-orders', 'edit', 'Transaction', 'Edit — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (274, 'servicing-orders.delete', 'servicing-orders', 'delete', 'Transaction', 'Delete — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (275, 'servicing-orders.print', 'servicing-orders', 'print', 'Transaction', 'Print — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (276, 'servicing-orders.post', 'servicing-orders', 'post', 'Transaction', 'Post — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (277, 'servicing-orders.unpost', 'servicing-orders', 'unpost', 'Transaction', 'Unpost — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (278, 'servicing-orders.cancel', 'servicing-orders', 'cancel', 'Transaction', 'Cancel — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (279, 'servicing-orders.claim', 'servicing-orders', 'claim', 'Transaction', 'Claim — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (280, 'servicing-orders.release', 'servicing-orders', 'release', 'Transaction', 'Release — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (281, 'servicing-orders.complete', 'servicing-orders', 'complete', 'Transaction', 'Complete — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (282, 'servicing-orders.scan', 'servicing-orders', 'scan', 'Transaction', 'Scan — Servicing Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (283, 'dispatch-clearings.view', 'dispatch-clearings', 'view', 'Transaction', 'View — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (284, 'dispatch-clearings.create', 'dispatch-clearings', 'create', 'Transaction', 'Create — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (285, 'dispatch-clearings.edit', 'dispatch-clearings', 'edit', 'Transaction', 'Edit — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (286, 'dispatch-clearings.delete', 'dispatch-clearings', 'delete', 'Transaction', 'Delete — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (287, 'dispatch-clearings.print', 'dispatch-clearings', 'print', 'Transaction', 'Print — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (288, 'dispatch-clearings.post', 'dispatch-clearings', 'post', 'Transaction', 'Post — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (289, 'dispatch-clearings.unpost', 'dispatch-clearings', 'unpost', 'Transaction', 'Unpost — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (290, 'dispatch-clearings.cancel', 'dispatch-clearings', 'cancel', 'Transaction', 'Cancel — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (291, 'dispatch-clearings.fill', 'dispatch-clearings', 'fill', 'Transaction', 'Fill — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (292, 'dispatch-clearings.surrender', 'dispatch-clearings', 'surrender', 'Transaction', 'Surrender — Dispatch Clearings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (293, 'ar-ledgers.view', 'ar-ledgers', 'view', 'Accounting', 'View — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (294, 'ar-ledgers.create', 'ar-ledgers', 'create', 'Accounting', 'Create — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (295, 'ar-ledgers.edit', 'ar-ledgers', 'edit', 'Accounting', 'Edit — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (296, 'ar-ledgers.delete', 'ar-ledgers', 'delete', 'Accounting', 'Delete — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (297, 'ar-ledgers.print', 'ar-ledgers', 'print', 'Accounting', 'Print — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (298, 'ar-ledgers.post', 'ar-ledgers', 'post', 'Accounting', 'Post — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (299, 'ar-ledgers.unpost', 'ar-ledgers', 'unpost', 'Accounting', 'Unpost — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (300, 'ar-ledgers.cancel', 'ar-ledgers', 'cancel', 'Accounting', 'Cancel — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (301, 'ar-ledgers.pay', 'ar-ledgers', 'pay', 'Accounting', 'Pay — Ar Ledgers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (302, 'ar-payments.view', 'ar-payments', 'view', 'Accounting', 'View — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (303, 'ar-payments.create', 'ar-payments', 'create', 'Accounting', 'Create — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (304, 'ar-payments.edit', 'ar-payments', 'edit', 'Accounting', 'Edit — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (305, 'ar-payments.delete', 'ar-payments', 'delete', 'Accounting', 'Delete — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (306, 'ar-payments.print', 'ar-payments', 'print', 'Accounting', 'Print — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (308, 'ar-payments.unpost', 'ar-payments', 'unpost', 'Accounting', 'Unpost — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (309, 'ar-payments.cancel', 'ar-payments', 'cancel', 'Accounting', 'Cancel — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (310, 'ar-payments.verify', 'ar-payments', 'verify', 'Accounting', 'Verify — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (311, 'ar-payments.unverify', 'ar-payments', 'unverify', 'Accounting', 'Unverify — Ar Payments', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (312, 'remittances.view', 'remittances', 'view', 'Accounting', 'View — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (313, 'remittances.create', 'remittances', 'create', 'Accounting', 'Create — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (314, 'remittances.edit', 'remittances', 'edit', 'Accounting', 'Edit — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (315, 'remittances.delete', 'remittances', 'delete', 'Accounting', 'Delete — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (316, 'remittances.print', 'remittances', 'print', 'Accounting', 'Print — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (317, 'remittances.post', 'remittances', 'post', 'Accounting', 'Post — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (318, 'remittances.unpost', 'remittances', 'unpost', 'Accounting', 'Unpost — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (319, 'remittances.cancel', 'remittances', 'cancel', 'Accounting', 'Cancel — Remittances', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (320, 'cashier-deposits.view', 'cashier-deposits', 'view', 'Accounting', 'View — Cashier Deposits', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (321, 'cashier-deposits.create', 'cashier-deposits', 'create', 'Accounting', 'Create — Cashier Deposits', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (322, 'cashier-deposits.edit', 'cashier-deposits', 'edit', 'Accounting', 'Edit — Cashier Deposits', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (323, 'cashier-deposits.delete', 'cashier-deposits', 'delete', 'Accounting', 'Delete — Cashier Deposits', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (324, 'cashier-deposits.print', 'cashier-deposits', 'print', 'Accounting', 'Print — Cashier Deposits', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (325, 'cashier-deposits.post', 'cashier-deposits', 'post', 'Accounting', 'Post — Cashier Deposits', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (326, 'cashier-deposits.unpost', 'cashier-deposits', 'unpost', 'Accounting', 'Unpost — Cashier Deposits', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (327, 'cashier-switchings.view', 'cashier-switchings', 'view', 'Accounting', 'View — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (328, 'cashier-switchings.create', 'cashier-switchings', 'create', 'Accounting', 'Create — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (329, 'cashier-switchings.edit', 'cashier-switchings', 'edit', 'Accounting', 'Edit — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (330, 'cashier-switchings.delete', 'cashier-switchings', 'delete', 'Accounting', 'Delete — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (331, 'cashier-switchings.print', 'cashier-switchings', 'print', 'Accounting', 'Print — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (332, 'cashier-switchings.post', 'cashier-switchings', 'post', 'Accounting', 'Post — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (333, 'cashier-switchings.unpost', 'cashier-switchings', 'unpost', 'Accounting', 'Unpost — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (334, 'cashier-switchings.cancel', 'cashier-switchings', 'cancel', 'Accounting', 'Cancel — Cashier Switchings', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (335, 'cheques.view', 'cheques', 'view', 'Accounting', 'View — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (336, 'cheques.create', 'cheques', 'create', 'Accounting', 'Create — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (337, 'cheques.edit', 'cheques', 'edit', 'Accounting', 'Edit — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (338, 'cheques.delete', 'cheques', 'delete', 'Accounting', 'Delete — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (339, 'cheques.print', 'cheques', 'print', 'Accounting', 'Print — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (340, 'cheques.post', 'cheques', 'post', 'Accounting', 'Post — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (341, 'cheques.unpost', 'cheques', 'unpost', 'Accounting', 'Unpost — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (342, 'cheques.cancel', 'cheques', 'cancel', 'Accounting', 'Cancel — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (343, 'cheques.deposit', 'cheques', 'deposit', 'Accounting', 'Deposit — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (344, 'cheques.clear', 'cheques', 'clear', 'Accounting', 'Clear — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (345, 'cheques.bounce', 'cheques', 'bounce', 'Accounting', 'Bounce — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (346, 'cheques.replace', 'cheques', 'replace', 'Accounting', 'Replace — Cheques', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (347, 'vouchers.view', 'vouchers', 'view', 'Accounting', 'View — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (348, 'vouchers.create', 'vouchers', 'create', 'Accounting', 'Create — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (349, 'vouchers.edit', 'vouchers', 'edit', 'Accounting', 'Edit — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (350, 'vouchers.delete', 'vouchers', 'delete', 'Accounting', 'Delete — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (351, 'vouchers.print', 'vouchers', 'print', 'Accounting', 'Print — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (352, 'vouchers.post', 'vouchers', 'post', 'Accounting', 'Post — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (353, 'vouchers.unpost', 'vouchers', 'unpost', 'Accounting', 'Unpost — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (354, 'vouchers.cancel', 'vouchers', 'cancel', 'Accounting', 'Cancel — Vouchers', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (355, 'credit-notes.view', 'credit-notes', 'view', 'Accounting', 'View — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (356, 'credit-notes.create', 'credit-notes', 'create', 'Accounting', 'Create — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (357, 'credit-notes.edit', 'credit-notes', 'edit', 'Accounting', 'Edit — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (358, 'credit-notes.delete', 'credit-notes', 'delete', 'Accounting', 'Delete — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (359, 'credit-notes.print', 'credit-notes', 'print', 'Accounting', 'Print — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (360, 'credit-notes.post', 'credit-notes', 'post', 'Accounting', 'Post — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (361, 'credit-notes.unpost', 'credit-notes', 'unpost', 'Accounting', 'Unpost — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (362, 'credit-notes.cancel', 'credit-notes', 'cancel', 'Accounting', 'Cancel — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (363, 'credit-notes.reprint', 'credit-notes', 'reprint', 'Accounting', 'Reprint — Credit Notes', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (364, 'users.view', 'users', 'view', 'System', 'View — Users', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (365, 'users.create', 'users', 'create', 'System', 'Create — Users', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (366, 'users.edit', 'users', 'edit', 'System', 'Edit — Users', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (367, 'users.delete', 'users', 'delete', 'System', 'Delete — Users', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (368, 'roles.view', 'roles', 'view', 'System', 'View — Roles', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (369, 'roles.edit', 'roles', 'edit', 'System', 'Edit — Roles', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (370, 'modules.view', 'modules', 'view', 'System', 'View — Modules', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (371, 'modules.create', 'modules', 'create', 'System', 'Create — Modules', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (372, 'modules.edit', 'modules', 'edit', 'System', 'Edit — Modules', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (373, 'modules.delete', 'modules', 'delete', 'System', 'Delete — Modules', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (374, 'sms-messages.view', 'sms-messages', 'view', 'System', 'View — Sms Messages', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (375, 'sms-messages.ingest', 'sms-messages', 'ingest', 'System', 'Ingest — Sms Messages', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (376, 'sms-messages.reprocess', 'sms-messages', 'reprocess', 'System', 'Reprocess — Sms Messages', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (377, 'sms-bad-orders.view', 'sms-bad-orders', 'view', 'System', 'View — Sms Bad Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (378, 'sms-bad-orders.resolve', 'sms-bad-orders', 'resolve', 'System', 'Resolve — Sms Bad Orders', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (379, 'vendors.view', 'vendors', 'view', 'System', 'View — Vendors', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (380, 'vendors.edit', 'vendors', 'edit', 'System', 'Edit — Vendors', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (381, 'vendors.link', 'vendors', 'link', 'System', 'Link — Vendors', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (382, 'audit-trails.view', 'audit-trails', 'view', 'System', 'View — Audit Trails', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (383, 'reports-accounting.view', 'reports-accounting', 'view', 'Reports', 'View — Reports Accounting', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (384, 'reports-costing.view', 'reports-costing', 'view', 'Reports', 'View — Reports Costing', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (385, 'reports-pos.view', 'reports-pos', 'view', 'Reports', 'View — Reports Pos', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (386, 'reports-sales.view', 'reports-sales', 'view', 'Reports', 'View — Reports Sales', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (387, 'reports-transactions.view', 'reports-transactions', 'view', 'Reports', 'View — Reports Transactions', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (388, 'reports-inventory.view', 'reports-inventory', 'view', 'Reports', 'View — Reports Inventory', '2026-12-21 03:42:08', '2026-12-21 03:42:08');
INSERT INTO public.permissions (id, key, resource, action, "group", label, created_at, updated_at) VALUES (389, 'reports-master.view', 'reports-master', 'view', 'Reports', 'View — Reports Master', '2026-12-21 03:42:08', '2026-12-21 03:42:08');


--
-- Data for Name: personal_access_tokens; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: physical_inventories; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: physical_inventory_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: picklist_lines; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: picklist_scan_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: picklists; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: pickup_authorities; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: pickup_authority_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: principals; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: programs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: purchase_order_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: purchase_orders; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: return_credit_notes; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: roles; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (1, 'SYSTEM', 'System', true, 1, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (2, 'ADMINISTRATOR', 'Administrator', true, 2, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (3, 'MANAGERIAL', 'Managerial', false, 3, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (4, 'SUPERVISORY', 'Supervisory', false, 4, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (5, 'CLERK', 'Clerk', false, 5, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (6, 'REPORTS', 'Reports', false, 6, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (7, 'AR_OFFICER', 'A/R Officer', false, 7, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (8, 'DISPATCH_OFFICER', 'Dispatch Officer', false, 8, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (9, 'BILLER', 'Biller', false, 9, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (10, 'CASHIER', 'Cashier', false, 10, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (11, 'CONSOLIDATOR', 'Consolidator', false, 11, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (12, 'WH_SUPERVISOR', 'Warehouse Supervisor', false, 12, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (13, 'WH_CHECKER', 'Warehouse Checker', false, 13, '2026-12-21 03:42:06', '2026-12-21 03:42:06');
INSERT INTO public.roles (id, code, name, is_superadmin, display_order, created_at, updated_at) VALUES (14, 'PICKER', 'Picker', false, 14, '2026-12-21 03:42:06', '2026-12-21 03:42:06');


--
-- Data for Name: rounding_rules; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: routes; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sales_invoice_archives; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sales_invoice_item_extensions; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sales_invoice_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sales_invoices; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: salesman_groups; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: salesman_phones; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: salesmen; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: scan_invoice_outstandings; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: scan_invoice_pending_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: scan_invoice_return_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: scan_invoice_returns; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: servicing_order_lines; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: servicing_orders; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sessions; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sites; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sms_bad_order_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sms_messages; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: stock_adjustment_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: stock_adjustments; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: stock_locations; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: stock_receiving_batches; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: stock_receiving_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: stock_receivings; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: sub_categories; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: supplier_histories; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: suppliers; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.suppliers (id, code, name, address_street, address_other, zip_code, email, contact_person, contact_position, remarks, phone_1, phone_2, phone_3, terms, discount_4, discount_5, discount_6, discount_7, min_order, multiplier, visit_frequency, delivery_days, status, credit_limit, credit_balance, debit_memo, created_by, created_at, updated_at) VALUES (1, '001', 'MEGA FISHING CORPORATION-A', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'INACTIVE', NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.suppliers (id, code, name, address_street, address_other, zip_code, email, contact_person, contact_position, remarks, phone_1, phone_2, phone_3, terms, discount_4, discount_5, discount_6, discount_7, min_order, multiplier, visit_frequency, delivery_days, status, credit_limit, credit_balance, debit_memo, created_by, created_at, updated_at) VALUES (2, '011', 'MONDELEZ PHILIPPINES-B', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'INACTIVE', NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.suppliers (id, code, name, address_street, address_other, zip_code, email, contact_person, contact_position, remarks, phone_1, phone_2, phone_3, terms, discount_4, discount_5, discount_6, discount_7, min_order, multiplier, visit_frequency, delivery_days, status, credit_limit, credit_balance, debit_memo, created_by, created_at, updated_at) VALUES (3, '015', 'MONDELEZ PHILIPPINES', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'INACTIVE', NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.suppliers (id, code, name, address_street, address_other, zip_code, email, contact_person, contact_position, remarks, phone_1, phone_2, phone_3, terms, discount_4, discount_5, discount_6, discount_7, min_order, multiplier, visit_frequency, delivery_days, status, credit_limit, credit_balance, debit_memo, created_by, created_at, updated_at) VALUES (4, 'ALL', 'ALL SUPPLIER', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'INACTIVE', NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');
INSERT INTO public.suppliers (id, code, name, address_street, address_other, zip_code, email, contact_person, contact_position, remarks, phone_1, phone_2, phone_3, terms, discount_4, discount_5, discount_6, discount_7, min_order, multiplier, visit_frequency, delivery_days, status, credit_limit, credit_balance, debit_memo, created_by, created_at, updated_at) VALUES (5, 'V54', 'V54', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'INACTIVE', NULL, NULL, NULL, NULL, '2026-12-21 03:41:55', '2026-12-21 03:41:55');


--
-- Data for Name: team_leaders; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: transfer_in_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: transfer_ins; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: transfer_out_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: transfer_outs; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: units_of_measure; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: users; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: value_point_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: value_points; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: van_loading_lines; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: van_loading_returns; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: van_loadings; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: vehicles; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: vendor_invoices; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: vendors; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: voucher_accounts; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: voucher_adjustments; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: voucher_deductions; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: vouchers; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: warehouse_manifest_documents; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: warehouse_manifest_line_items; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Data for Name: warehouse_manifests; Type: TABLE DATA; Schema: public; Owner: -
--



--
-- Name: acc_banks_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.acc_banks_id_seq', 1, false);


--
-- Name: acc_companies_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.acc_companies_id_seq', 1, false);


--
-- Name: add_ons_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.add_ons_id_seq', 1, false);


--
-- Name: ap_deductions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ap_deductions_id_seq', 1, false);


--
-- Name: ar_codes_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ar_codes_id_seq', 1, false);


--
-- Name: ar_ledger_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ar_ledger_items_id_seq', 1, false);


--
-- Name: ar_ledgers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ar_ledgers_id_seq', 1, false);


--
-- Name: ar_payment_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ar_payment_items_id_seq', 1, false);


--
-- Name: ar_payments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ar_payments_id_seq', 1, false);


--
-- Name: areas_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.areas_id_seq', 1, false);


--
-- Name: audit_trails_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.audit_trails_id_seq', 1, false);


--
-- Name: bad_order_types_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.bad_order_types_id_seq', 1, false);


--
-- Name: banks_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.banks_id_seq', 1, false);


--
-- Name: branches_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.branches_id_seq', 7, true);


--
-- Name: cash_denominations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cash_denominations_id_seq', 1, false);


--
-- Name: cashier_deposits_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cashier_deposits_id_seq', 1, false);


--
-- Name: cashier_switchings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cashier_switchings_id_seq', 1, false);


--
-- Name: categories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.categories_id_seq', 1, false);


--
-- Name: chart_accounts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.chart_accounts_id_seq', 1, false);


--
-- Name: cheque_applications_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cheque_applications_id_seq', 1, false);


--
-- Name: cheques_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cheques_id_seq', 1, false);


--
-- Name: classifications_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.classifications_id_seq', 1, false);


--
-- Name: cn_customers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cn_customers_id_seq', 1, false);


--
-- Name: cn_locations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cn_locations_id_seq', 1, false);


--
-- Name: companies_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.companies_id_seq', 1, false);


--
-- Name: cost_histories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.cost_histories_id_seq', 1, false);


--
-- Name: credit_memo_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.credit_memo_items_id_seq', 1, false);


--
-- Name: credit_memos_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.credit_memos_id_seq', 1, false);


--
-- Name: credit_note_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.credit_note_items_id_seq', 1, false);


--
-- Name: credit_notes_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.credit_notes_id_seq', 1, false);


--
-- Name: customer_discounts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.customer_discounts_id_seq', 1, false);


--
-- Name: customer_groups_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.customer_groups_id_seq', 1, false);


--
-- Name: customer_histories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.customer_histories_id_seq', 1, false);


--
-- Name: customer_types_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.customer_types_id_seq', 1, false);


--
-- Name: customer_value_cards_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.customer_value_cards_id_seq', 1, false);


--
-- Name: customers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.customers_id_seq', 1, false);


--
-- Name: damage_memo_details_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.damage_memo_details_id_seq', 1, false);


--
-- Name: damage_memo_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.damage_memo_items_id_seq', 1, false);


--
-- Name: damage_memos_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.damage_memos_id_seq', 1, false);


--
-- Name: delivery_entries_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.delivery_entries_id_seq', 1, false);


--
-- Name: delivery_infos_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.delivery_infos_id_seq', 1, false);


--
-- Name: departments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.departments_id_seq', 1, false);


--
-- Name: depository_accounts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.depository_accounts_id_seq', 1, false);


--
-- Name: discount_tags_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.discount_tags_id_seq', 3, true);


--
-- Name: discounts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.discounts_id_seq', 1, false);


--
-- Name: dispatch_clearing_credit_notes_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.dispatch_clearing_credit_notes_id_seq', 1, false);


--
-- Name: dispatch_clearing_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.dispatch_clearing_items_id_seq', 1, false);


--
-- Name: dispatch_clearings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.dispatch_clearings_id_seq', 1, false);


--
-- Name: doc_statuses_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.doc_statuses_id_seq', 13, true);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 1, false);


--
-- Name: invoice_terms_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.invoice_terms_id_seq', 1, false);


--
-- Name: item_histories_control_no_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.item_histories_control_no_seq', 1, false);


--
-- Name: item_histories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.item_histories_id_seq', 1, false);


--
-- Name: item_types_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.item_types_id_seq', 1, false);


--
-- Name: items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.items_id_seq', 1, false);


--
-- Name: jobs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);


--
-- Name: journal_lines_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.journal_lines_id_seq', 1, false);


--
-- Name: journals_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.journals_id_seq', 1, false);


--
-- Name: location_transfer_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.location_transfer_items_id_seq', 1, false);


--
-- Name: location_transfers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.location_transfers_id_seq', 1, false);


--
-- Name: migrations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.migrations_id_seq', 186, true);


--
-- Name: misc_stock_in_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.misc_stock_in_items_id_seq', 1, false);


--
-- Name: misc_stock_ins_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.misc_stock_ins_id_seq', 1, false);


--
-- Name: misc_stock_out_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.misc_stock_out_items_id_seq', 1, false);


--
-- Name: misc_stock_outs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.misc_stock_outs_id_seq', 1, false);


--
-- Name: modules_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.modules_id_seq', 1, false);


--
-- Name: movement_types_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.movement_types_id_seq', 13, true);


--
-- Name: number_counters_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.number_counters_id_seq', 6, true);


--
-- Name: order_slip_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.order_slip_items_id_seq', 1, false);


--
-- Name: order_slips_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.order_slips_id_seq', 1, false);


--
-- Name: pay_statuses_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pay_statuses_id_seq', 4, true);


--
-- Name: payees_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.payees_id_seq', 1, false);


--
-- Name: payment_remittance_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.payment_remittance_items_id_seq', 1, false);


--
-- Name: payment_remittances_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.payment_remittances_id_seq', 1, false);


--
-- Name: permissions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.permissions_id_seq', 389, true);


--
-- Name: personal_access_tokens_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.personal_access_tokens_id_seq', 1, false);


--
-- Name: physical_inventories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.physical_inventories_id_seq', 1, false);


--
-- Name: physical_inventory_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.physical_inventory_items_id_seq', 1, false);


--
-- Name: picklist_lines_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.picklist_lines_id_seq', 1, false);


--
-- Name: picklist_scan_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.picklist_scan_items_id_seq', 1, false);


--
-- Name: picklists_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.picklists_id_seq', 1, false);


--
-- Name: pickup_authorities_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pickup_authorities_id_seq', 1, false);


--
-- Name: pickup_authority_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.pickup_authority_items_id_seq', 1, false);


--
-- Name: principals_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.principals_id_seq', 1, false);


--
-- Name: programs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.programs_id_seq', 1, false);


--
-- Name: purchase_order_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.purchase_order_items_id_seq', 1, false);


--
-- Name: purchase_orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.purchase_orders_id_seq', 1, false);


--
-- Name: return_credit_notes_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.return_credit_notes_id_seq', 1, false);


--
-- Name: roles_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.roles_id_seq', 14, true);


--
-- Name: rounding_rules_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.rounding_rules_id_seq', 1, false);


--
-- Name: routes_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.routes_id_seq', 1, false);


--
-- Name: sales_invoice_archives_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sales_invoice_archives_id_seq', 1, false);


--
-- Name: sales_invoice_item_extensions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sales_invoice_item_extensions_id_seq', 1, false);


--
-- Name: sales_invoice_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sales_invoice_items_id_seq', 1, false);


--
-- Name: sales_invoices_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sales_invoices_id_seq', 1, false);


--
-- Name: salesman_groups_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.salesman_groups_id_seq', 1, false);


--
-- Name: salesman_phones_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.salesman_phones_id_seq', 1, false);


--
-- Name: salesmen_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.salesmen_id_seq', 1, false);


--
-- Name: scan_invoice_outstandings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.scan_invoice_outstandings_id_seq', 1, false);


--
-- Name: scan_invoice_pending_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.scan_invoice_pending_items_id_seq', 1, false);


--
-- Name: scan_invoice_return_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.scan_invoice_return_items_id_seq', 1, false);


--
-- Name: scan_invoice_returns_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.scan_invoice_returns_id_seq', 1, false);


--
-- Name: servicing_order_lines_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.servicing_order_lines_id_seq', 1, false);


--
-- Name: servicing_orders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.servicing_orders_id_seq', 1, false);


--
-- Name: sites_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sites_id_seq', 1, false);


--
-- Name: sms_bad_order_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sms_bad_order_items_id_seq', 1, false);


--
-- Name: sms_messages_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sms_messages_id_seq', 1, false);


--
-- Name: stock_adjustment_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stock_adjustment_items_id_seq', 1, false);


--
-- Name: stock_adjustments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stock_adjustments_id_seq', 1, false);


--
-- Name: stock_locations_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stock_locations_id_seq', 1, false);


--
-- Name: stock_receiving_batches_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stock_receiving_batches_id_seq', 1, false);


--
-- Name: stock_receiving_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stock_receiving_items_id_seq', 1, false);


--
-- Name: stock_receivings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.stock_receivings_id_seq', 1, false);


--
-- Name: sub_categories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.sub_categories_id_seq', 1, false);


--
-- Name: supplier_histories_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.supplier_histories_id_seq', 1, false);


--
-- Name: suppliers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.suppliers_id_seq', 5, true);


--
-- Name: team_leaders_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.team_leaders_id_seq', 1, false);


--
-- Name: transfer_in_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.transfer_in_items_id_seq', 1, false);


--
-- Name: transfer_ins_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.transfer_ins_id_seq', 1, false);


--
-- Name: transfer_out_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.transfer_out_items_id_seq', 1, false);


--
-- Name: transfer_outs_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.transfer_outs_id_seq', 1, false);


--
-- Name: units_of_measure_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.units_of_measure_id_seq', 1, false);


--
-- Name: users_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.users_id_seq', 1, false);


--
-- Name: value_point_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.value_point_items_id_seq', 1, false);


--
-- Name: value_points_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.value_points_id_seq', 1, false);


--
-- Name: van_loading_lines_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.van_loading_lines_id_seq', 1, false);


--
-- Name: van_loading_returns_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.van_loading_returns_id_seq', 1, false);


--
-- Name: van_loadings_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.van_loadings_id_seq', 1, false);


--
-- Name: vehicles_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.vehicles_id_seq', 1, false);


--
-- Name: vendor_invoices_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.vendor_invoices_id_seq', 1, false);


--
-- Name: vendors_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.vendors_id_seq', 1, false);


--
-- Name: voucher_accounts_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.voucher_accounts_id_seq', 1, false);


--
-- Name: voucher_adjustments_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.voucher_adjustments_id_seq', 1, false);


--
-- Name: voucher_deductions_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.voucher_deductions_id_seq', 1, false);


--
-- Name: vouchers_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.vouchers_id_seq', 1, false);


--
-- Name: warehouse_manifest_documents_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.warehouse_manifest_documents_id_seq', 1, false);


--
-- Name: warehouse_manifest_line_items_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.warehouse_manifest_line_items_id_seq', 1, false);


--
-- Name: warehouse_manifests_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.warehouse_manifests_id_seq', 1, false);


--
-- Name: acc_banks acc_banks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.acc_banks
    ADD CONSTRAINT acc_banks_pkey PRIMARY KEY (id);


--
-- Name: acc_companies acc_companies_legacy_company_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.acc_companies
    ADD CONSTRAINT acc_companies_legacy_company_id_unique UNIQUE (legacy_company_id);


--
-- Name: acc_companies acc_companies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.acc_companies
    ADD CONSTRAINT acc_companies_pkey PRIMARY KEY (id);


--
-- Name: add_ons add_ons_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.add_ons
    ADD CONSTRAINT add_ons_legacy_code_unique UNIQUE (code);


--
-- Name: add_ons add_ons_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.add_ons
    ADD CONSTRAINT add_ons_pkey PRIMARY KEY (id);


--
-- Name: ap_deductions ap_deductions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ap_deductions
    ADD CONSTRAINT ap_deductions_pkey PRIMARY KEY (id);


--
-- Name: ar_codes ar_codes_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_codes
    ADD CONSTRAINT ar_codes_legacy_code_unique UNIQUE (code);


--
-- Name: ar_codes ar_codes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_codes
    ADD CONSTRAINT ar_codes_pkey PRIMARY KEY (id);


--
-- Name: ar_ledger_items ar_ledger_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_pkey PRIMARY KEY (id);


--
-- Name: ar_ledgers ar_ledgers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers
    ADD CONSTRAINT ar_ledgers_pkey PRIMARY KEY (id);


--
-- Name: ar_payment_items ar_payment_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payment_items
    ADD CONSTRAINT ar_payment_items_pkey PRIMARY KEY (id);


--
-- Name: ar_payments ar_payments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments
    ADD CONSTRAINT ar_payments_pkey PRIMARY KEY (id);


--
-- Name: areas areas_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_legacy_code_unique UNIQUE (code);


--
-- Name: areas areas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_pkey PRIMARY KEY (id);


--
-- Name: audit_trails audit_trails_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_trails
    ADD CONSTRAINT audit_trails_pkey PRIMARY KEY (id);


--
-- Name: bad_order_types bad_order_types_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bad_order_types
    ADD CONSTRAINT bad_order_types_legacy_code_unique UNIQUE (code);


--
-- Name: bad_order_types bad_order_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bad_order_types
    ADD CONSTRAINT bad_order_types_pkey PRIMARY KEY (id);


--
-- Name: banks banks_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.banks
    ADD CONSTRAINT banks_legacy_code_unique UNIQUE (code);


--
-- Name: banks banks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.banks
    ADD CONSTRAINT banks_pkey PRIMARY KEY (id);


--
-- Name: branches branches_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_legacy_code_unique UNIQUE (code);


--
-- Name: branches branches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: cash_denominations cash_denominations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_denominations
    ADD CONSTRAINT cash_denominations_pkey PRIMARY KEY (id);


--
-- Name: cashier_deposits cashier_deposits_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_deposits
    ADD CONSTRAINT cashier_deposits_pkey PRIMARY KEY (id);


--
-- Name: cashier_switchings cashier_switchings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings
    ADD CONSTRAINT cashier_switchings_pkey PRIMARY KEY (id);


--
-- Name: categories categories_classification_id_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_classification_id_legacy_code_unique UNIQUE (classification_id, legacy_code);


--
-- Name: categories categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_pkey PRIMARY KEY (id);


--
-- Name: chart_accounts chart_accounts_account_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.chart_accounts
    ADD CONSTRAINT chart_accounts_account_code_unique UNIQUE (account_code);


--
-- Name: chart_accounts chart_accounts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.chart_accounts
    ADD CONSTRAINT chart_accounts_pkey PRIMARY KEY (id);


--
-- Name: cheque_applications cheque_applications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheque_applications
    ADD CONSTRAINT cheque_applications_pkey PRIMARY KEY (id);


--
-- Name: cheques cheques_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_pkey PRIMARY KEY (id);


--
-- Name: classifications classifications_department_id_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classifications
    ADD CONSTRAINT classifications_department_id_legacy_code_unique UNIQUE (department_id, legacy_code);


--
-- Name: classifications classifications_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classifications
    ADD CONSTRAINT classifications_pkey PRIMARY KEY (id);


--
-- Name: cn_customers cn_customers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cn_customers
    ADD CONSTRAINT cn_customers_pkey PRIMARY KEY (id);


--
-- Name: cn_locations cn_locations_legacy_location_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cn_locations
    ADD CONSTRAINT cn_locations_legacy_location_id_unique UNIQUE (legacy_location_id);


--
-- Name: cn_locations cn_locations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cn_locations
    ADD CONSTRAINT cn_locations_pkey PRIMARY KEY (id);


--
-- Name: companies companies_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_name_unique UNIQUE (name);


--
-- Name: companies companies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_pkey PRIMARY KEY (id);


--
-- Name: cost_histories cost_histories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cost_histories
    ADD CONSTRAINT cost_histories_pkey PRIMARY KEY (id);


--
-- Name: credit_memo_items credit_memo_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memo_items
    ADD CONSTRAINT credit_memo_items_pkey PRIMARY KEY (id);


--
-- Name: credit_memos credit_memos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_pkey PRIMARY KEY (id);


--
-- Name: credit_note_items credit_note_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_note_items
    ADD CONSTRAINT credit_note_items_pkey PRIMARY KEY (id);


--
-- Name: credit_notes credit_notes_legacy_cn_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_notes
    ADD CONSTRAINT credit_notes_legacy_cn_id_unique UNIQUE (legacy_cn_id);


--
-- Name: credit_notes credit_notes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_notes
    ADD CONSTRAINT credit_notes_pkey PRIMARY KEY (id);


--
-- Name: customer_discounts customer_discounts_customer_id_supplier_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_discounts
    ADD CONSTRAINT customer_discounts_customer_id_supplier_id_unique UNIQUE (customer_id, supplier_id);


--
-- Name: customer_discounts customer_discounts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_discounts
    ADD CONSTRAINT customer_discounts_pkey PRIMARY KEY (id);


--
-- Name: customer_groups customer_groups_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_groups
    ADD CONSTRAINT customer_groups_legacy_code_unique UNIQUE (code);


--
-- Name: customer_groups customer_groups_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_groups
    ADD CONSTRAINT customer_groups_pkey PRIMARY KEY (id);


--
-- Name: customer_histories customer_histories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_histories
    ADD CONSTRAINT customer_histories_pkey PRIMARY KEY (id);


--
-- Name: customer_types customer_types_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_types
    ADD CONSTRAINT customer_types_legacy_code_unique UNIQUE (code);


--
-- Name: customer_types customer_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_types
    ADD CONSTRAINT customer_types_pkey PRIMARY KEY (id);


--
-- Name: customer_value_cards customer_value_cards_card_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_value_cards
    ADD CONSTRAINT customer_value_cards_card_number_unique UNIQUE (card_number);


--
-- Name: customer_value_cards customer_value_cards_customer_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_value_cards
    ADD CONSTRAINT customer_value_cards_customer_id_unique UNIQUE (customer_id);


--
-- Name: customer_value_cards customer_value_cards_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_value_cards
    ADD CONSTRAINT customer_value_cards_pkey PRIMARY KEY (id);


--
-- Name: customers customers_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_legacy_code_unique UNIQUE (code);


--
-- Name: customers customers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_pkey PRIMARY KEY (id);


--
-- Name: damage_memo_details damage_memo_details_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_details
    ADD CONSTRAINT damage_memo_details_pkey PRIMARY KEY (id);


--
-- Name: damage_memo_items damage_memo_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_items
    ADD CONSTRAINT damage_memo_items_pkey PRIMARY KEY (id);


--
-- Name: damage_memos damage_memos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_pkey PRIMARY KEY (id);


--
-- Name: dispatch_clearing_credit_notes dc_credit_notes_line_cn_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_credit_notes
    ADD CONSTRAINT dc_credit_notes_line_cn_unique UNIQUE (dispatch_clearing_item_id, credit_note_id);


--
-- Name: deduction_natures deduction_natures_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.deduction_natures
    ADD CONSTRAINT deduction_natures_pkey PRIMARY KEY (id);


--
-- Name: delivery_entries delivery_entries_legacy_entry_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_entries
    ADD CONSTRAINT delivery_entries_legacy_entry_id_unique UNIQUE (legacy_entry_id);


--
-- Name: delivery_entries delivery_entries_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_entries
    ADD CONSTRAINT delivery_entries_pkey PRIMARY KEY (id);


--
-- Name: delivery_infos delivery_infos_legacy_info_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_infos
    ADD CONSTRAINT delivery_infos_legacy_info_id_unique UNIQUE (legacy_info_id);


--
-- Name: delivery_infos delivery_infos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_infos
    ADD CONSTRAINT delivery_infos_pkey PRIMARY KEY (id);


--
-- Name: departments departments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.departments
    ADD CONSTRAINT departments_pkey PRIMARY KEY (id);


--
-- Name: depository_accounts depository_accounts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.depository_accounts
    ADD CONSTRAINT depository_accounts_pkey PRIMARY KEY (id);


--
-- Name: discount_tags discount_tags_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discount_tags
    ADD CONSTRAINT discount_tags_code_unique UNIQUE (code);


--
-- Name: discount_tags discount_tags_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discount_tags
    ADD CONSTRAINT discount_tags_name_unique UNIQUE (name);


--
-- Name: discount_tags discount_tags_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discount_tags
    ADD CONSTRAINT discount_tags_pkey PRIMARY KEY (id);


--
-- Name: discounts discounts_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discounts
    ADD CONSTRAINT discounts_legacy_code_unique UNIQUE (code);


--
-- Name: discounts discounts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discounts
    ADD CONSTRAINT discounts_pkey PRIMARY KEY (id);


--
-- Name: dispatch_clearing_credit_notes dispatch_clearing_credit_notes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_credit_notes
    ADD CONSTRAINT dispatch_clearing_credit_notes_pkey PRIMARY KEY (id);


--
-- Name: dispatch_clearing_items dispatch_clearing_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_items
    ADD CONSTRAINT dispatch_clearing_items_pkey PRIMARY KEY (id);


--
-- Name: dispatch_clearings dispatch_clearings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearings
    ADD CONSTRAINT dispatch_clearings_pkey PRIMARY KEY (id);


--
-- Name: doc_statuses doc_statuses_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.doc_statuses
    ADD CONSTRAINT doc_statuses_name_unique UNIQUE (name);


--
-- Name: doc_statuses doc_statuses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.doc_statuses
    ADD CONSTRAINT doc_statuses_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: invoice_terms invoice_terms_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.invoice_terms
    ADD CONSTRAINT invoice_terms_pkey PRIMARY KEY (id);


--
-- Name: item_histories item_histories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_histories
    ADD CONSTRAINT item_histories_pkey PRIMARY KEY (id);


--
-- Name: item_types item_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_types
    ADD CONSTRAINT item_types_code_unique UNIQUE (code);


--
-- Name: item_types item_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_types
    ADD CONSTRAINT item_types_pkey PRIMARY KEY (id);


--
-- Name: items items_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_legacy_code_unique UNIQUE (code);


--
-- Name: items items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_pkey PRIMARY KEY (id);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: journal_lines journal_lines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_lines
    ADD CONSTRAINT journal_lines_pkey PRIMARY KEY (id);


--
-- Name: journals journals_legacy_journal_no_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journals
    ADD CONSTRAINT journals_legacy_journal_no_unique UNIQUE (legacy_journal_no);


--
-- Name: journals journals_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journals
    ADD CONSTRAINT journals_pkey PRIMARY KEY (id);


--
-- Name: location_transfer_items location_transfer_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfer_items
    ADD CONSTRAINT location_transfer_items_pkey PRIMARY KEY (id);


--
-- Name: location_transfers location_transfers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfers
    ADD CONSTRAINT location_transfers_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: misc_stock_in_items misc_stock_in_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_in_items
    ADD CONSTRAINT misc_stock_in_items_pkey PRIMARY KEY (id);


--
-- Name: misc_stock_ins misc_stock_ins_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_pkey PRIMARY KEY (id);


--
-- Name: misc_stock_out_items misc_stock_out_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_out_items
    ADD CONSTRAINT misc_stock_out_items_pkey PRIMARY KEY (id);


--
-- Name: misc_stock_outs misc_stock_outs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_pkey PRIMARY KEY (id);


--
-- Name: modules modules_group_number_code_number_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.modules
    ADD CONSTRAINT modules_group_number_code_number_unique UNIQUE (group_number, code_number);


--
-- Name: modules modules_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.modules
    ADD CONSTRAINT modules_pkey PRIMARY KEY (id);


--
-- Name: movement_types movement_types_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.movement_types
    ADD CONSTRAINT movement_types_code_unique UNIQUE (code);


--
-- Name: movement_types movement_types_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.movement_types
    ADD CONSTRAINT movement_types_pkey PRIMARY KEY (id);


--
-- Name: number_counters number_counters_key_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.number_counters
    ADD CONSTRAINT number_counters_key_unique UNIQUE (key);


--
-- Name: number_counters number_counters_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.number_counters
    ADD CONSTRAINT number_counters_pkey PRIMARY KEY (id);


--
-- Name: order_slip_items order_slip_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slip_items
    ADD CONSTRAINT order_slip_items_pkey PRIMARY KEY (id);


--
-- Name: order_slips order_slips_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_pkey PRIMARY KEY (id);


--
-- Name: order_slips order_slips_submission_key_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_submission_key_unique UNIQUE (submission_key);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: pay_statuses pay_statuses_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pay_statuses
    ADD CONSTRAINT pay_statuses_name_unique UNIQUE (name);


--
-- Name: pay_statuses pay_statuses_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pay_statuses
    ADD CONSTRAINT pay_statuses_pkey PRIMARY KEY (id);


--
-- Name: payees payees_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payees
    ADD CONSTRAINT payees_pkey PRIMARY KEY (id);


--
-- Name: payment_remittance_items payment_remittance_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittance_items
    ADD CONSTRAINT payment_remittance_items_pkey PRIMARY KEY (id);


--
-- Name: payment_remittances payment_remittances_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances
    ADD CONSTRAINT payment_remittances_pkey PRIMARY KEY (id);


--
-- Name: permission_role permission_role_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permission_role
    ADD CONSTRAINT permission_role_pkey PRIMARY KEY (permission_id, role_id);


--
-- Name: permission_user permission_user_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permission_user
    ADD CONSTRAINT permission_user_pkey PRIMARY KEY (permission_id, user_id);


--
-- Name: permissions permissions_key_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_key_unique UNIQUE (key);


--
-- Name: permissions permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_pkey PRIMARY KEY (id);


--
-- Name: personal_access_tokens personal_access_tokens_token_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_token_unique UNIQUE (token);


--
-- Name: physical_inventories physical_inventories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories
    ADD CONSTRAINT physical_inventories_pkey PRIMARY KEY (id);


--
-- Name: physical_inventory_items physical_inventory_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventory_items
    ADD CONSTRAINT physical_inventory_items_pkey PRIMARY KEY (id);


--
-- Name: picklist_lines picklist_lines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_lines
    ADD CONSTRAINT picklist_lines_pkey PRIMARY KEY (id);


--
-- Name: picklist_scan_items picklist_scan_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_scan_items
    ADD CONSTRAINT picklist_scan_items_pkey PRIMARY KEY (id);


--
-- Name: picklists picklists_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_pkey PRIMARY KEY (id);


--
-- Name: pickup_authorities pickup_authorities_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_pkey PRIMARY KEY (id);


--
-- Name: pickup_authority_items pickup_authority_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authority_items
    ADD CONSTRAINT pickup_authority_items_pkey PRIMARY KEY (id);


--
-- Name: principals principals_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.principals
    ADD CONSTRAINT principals_pkey PRIMARY KEY (id);


--
-- Name: principals principals_principal_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.principals
    ADD CONSTRAINT principals_principal_code_unique UNIQUE (principal_code);


--
-- Name: programs programs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.programs
    ADD CONSTRAINT programs_pkey PRIMARY KEY (id);


--
-- Name: programs programs_program_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.programs
    ADD CONSTRAINT programs_program_code_unique UNIQUE (program_code);


--
-- Name: purchase_order_items purchase_order_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_order_items
    ADD CONSTRAINT purchase_order_items_pkey PRIMARY KEY (id);


--
-- Name: purchase_orders purchase_orders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_pkey PRIMARY KEY (id);


--
-- Name: return_credit_notes return_credit_notes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.return_credit_notes
    ADD CONSTRAINT return_credit_notes_pkey PRIMARY KEY (id);


--
-- Name: roles roles_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_code_unique UNIQUE (code);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: rounding_rules rounding_rules_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rounding_rules
    ADD CONSTRAINT rounding_rules_pkey PRIMARY KEY (id);


--
-- Name: routes routes_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.routes
    ADD CONSTRAINT routes_legacy_code_unique UNIQUE (code);


--
-- Name: routes routes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.routes
    ADD CONSTRAINT routes_pkey PRIMARY KEY (id);


--
-- Name: sales_invoice_archives sales_invoice_archives_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_pkey PRIMARY KEY (id);


--
-- Name: sales_invoice_item_extensions sales_invoice_item_extensions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_item_extensions
    ADD CONSTRAINT sales_invoice_item_extensions_pkey PRIMARY KEY (id);


--
-- Name: sales_invoice_items sales_invoice_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_items
    ADD CONSTRAINT sales_invoice_items_pkey PRIMARY KEY (id);


--
-- Name: sales_invoices sales_invoices_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_pkey PRIMARY KEY (id);


--
-- Name: salesman_groups salesman_groups_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_groups
    ADD CONSTRAINT salesman_groups_legacy_code_unique UNIQUE (code);


--
-- Name: salesman_groups salesman_groups_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_groups
    ADD CONSTRAINT salesman_groups_pkey PRIMARY KEY (id);


--
-- Name: salesman_phones salesman_phones_phone_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_phones
    ADD CONSTRAINT salesman_phones_phone_unique UNIQUE (phone);


--
-- Name: salesman_phones salesman_phones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_phones
    ADD CONSTRAINT salesman_phones_pkey PRIMARY KEY (id);


--
-- Name: salesmen salesmen_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesmen
    ADD CONSTRAINT salesmen_legacy_code_unique UNIQUE (code);


--
-- Name: salesmen salesmen_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesmen
    ADD CONSTRAINT salesmen_pkey PRIMARY KEY (id);


--
-- Name: scan_invoice_outstandings scan_invoice_outstandings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_outstandings
    ADD CONSTRAINT scan_invoice_outstandings_pkey PRIMARY KEY (id);


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_pkey PRIMARY KEY (id);


--
-- Name: scan_invoice_return_items scan_invoice_return_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_return_items
    ADD CONSTRAINT scan_invoice_return_items_pkey PRIMARY KEY (id);


--
-- Name: scan_invoice_returns scan_invoice_returns_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_pkey PRIMARY KEY (id);


--
-- Name: servicing_order_lines servicing_order_lines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_order_lines
    ADD CONSTRAINT servicing_order_lines_pkey PRIMARY KEY (id);


--
-- Name: servicing_orders servicing_orders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: sites sites_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sites
    ADD CONSTRAINT sites_pkey PRIMARY KEY (id);


--
-- Name: sites sites_site_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sites
    ADD CONSTRAINT sites_site_code_unique UNIQUE (site_code);


--
-- Name: sms_bad_order_items sms_bad_order_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_bad_order_items
    ADD CONSTRAINT sms_bad_order_items_pkey PRIMARY KEY (id);


--
-- Name: sms_messages sms_messages_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_messages
    ADD CONSTRAINT sms_messages_pkey PRIMARY KEY (id);


--
-- Name: sms_messages sms_messages_source_external_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_messages
    ADD CONSTRAINT sms_messages_source_external_id_unique UNIQUE (source, external_id);


--
-- Name: stock_adjustment_items stock_adjustment_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustment_items
    ADD CONSTRAINT stock_adjustment_items_pkey PRIMARY KEY (id);


--
-- Name: stock_adjustments stock_adjustments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustments
    ADD CONSTRAINT stock_adjustments_pkey PRIMARY KEY (id);


--
-- Name: stock_locations stock_locations_legacy_item_code_legacy_location_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_locations
    ADD CONSTRAINT stock_locations_legacy_item_code_legacy_location_unique UNIQUE (legacy_item_code, legacy_location);


--
-- Name: stock_locations stock_locations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_locations
    ADD CONSTRAINT stock_locations_pkey PRIMARY KEY (id);


--
-- Name: stock_receiving_batches stock_receiving_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_batches
    ADD CONSTRAINT stock_receiving_batches_pkey PRIMARY KEY (id);


--
-- Name: stock_receiving_items stock_receiving_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_items
    ADD CONSTRAINT stock_receiving_items_pkey PRIMARY KEY (id);


--
-- Name: stock_receivings stock_receivings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receivings
    ADD CONSTRAINT stock_receivings_pkey PRIMARY KEY (id);


--
-- Name: sub_categories sub_categories_category_id_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sub_categories
    ADD CONSTRAINT sub_categories_category_id_legacy_code_unique UNIQUE (category_id, legacy_code);


--
-- Name: sub_categories sub_categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sub_categories
    ADD CONSTRAINT sub_categories_pkey PRIMARY KEY (id);


--
-- Name: supplier_histories supplier_histories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_histories
    ADD CONSTRAINT supplier_histories_pkey PRIMARY KEY (id);


--
-- Name: suppliers suppliers_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suppliers
    ADD CONSTRAINT suppliers_legacy_code_unique UNIQUE (code);


--
-- Name: suppliers suppliers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suppliers
    ADD CONSTRAINT suppliers_pkey PRIMARY KEY (id);


--
-- Name: team_leaders team_leaders_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.team_leaders
    ADD CONSTRAINT team_leaders_legacy_code_unique UNIQUE (code);


--
-- Name: team_leaders team_leaders_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.team_leaders
    ADD CONSTRAINT team_leaders_pkey PRIMARY KEY (id);


--
-- Name: transfer_in_items transfer_in_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_in_items
    ADD CONSTRAINT transfer_in_items_pkey PRIMARY KEY (id);


--
-- Name: transfer_ins transfer_ins_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_pkey PRIMARY KEY (id);


--
-- Name: transfer_out_items transfer_out_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_out_items
    ADD CONSTRAINT transfer_out_items_pkey PRIMARY KEY (id);


--
-- Name: transfer_outs transfer_outs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_pkey PRIMARY KEY (id);


--
-- Name: units_of_measure units_of_measure_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.units_of_measure
    ADD CONSTRAINT units_of_measure_legacy_code_unique UNIQUE (code);


--
-- Name: units_of_measure units_of_measure_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.units_of_measure
    ADD CONSTRAINT units_of_measure_pkey PRIMARY KEY (id);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_legacy_code_unique UNIQUE (code);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: value_point_items value_point_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_point_items
    ADD CONSTRAINT value_point_items_pkey PRIMARY KEY (id);


--
-- Name: value_points value_points_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_points
    ADD CONSTRAINT value_points_pkey PRIMARY KEY (id);


--
-- Name: van_loading_lines van_loading_lines_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_lines
    ADD CONSTRAINT van_loading_lines_pkey PRIMARY KEY (id);


--
-- Name: van_loading_returns van_loading_returns_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_returns
    ADD CONSTRAINT van_loading_returns_pkey PRIMARY KEY (id);


--
-- Name: van_loadings van_loadings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_pkey PRIMARY KEY (id);


--
-- Name: vehicles vehicles_legacy_code_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicles
    ADD CONSTRAINT vehicles_legacy_code_unique UNIQUE (code);


--
-- Name: vehicles vehicles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicles
    ADD CONSTRAINT vehicles_pkey PRIMARY KEY (id);


--
-- Name: vendor_invoices vendor_invoices_legacy_invoice_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_invoices
    ADD CONSTRAINT vendor_invoices_legacy_invoice_id_unique UNIQUE (legacy_invoice_id);


--
-- Name: vendor_invoices vendor_invoices_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_invoices
    ADD CONSTRAINT vendor_invoices_pkey PRIMARY KEY (id);


--
-- Name: vendors vendors_legacy_vendor_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendors
    ADD CONSTRAINT vendors_legacy_vendor_id_unique UNIQUE (legacy_vendor_id);


--
-- Name: vendors vendors_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendors
    ADD CONSTRAINT vendors_pkey PRIMARY KEY (id);


--
-- Name: voucher_accounts voucher_accounts_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_accounts
    ADD CONSTRAINT voucher_accounts_pkey PRIMARY KEY (id);


--
-- Name: voucher_adjustments voucher_adjustments_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_adjustments
    ADD CONSTRAINT voucher_adjustments_pkey PRIMARY KEY (id);


--
-- Name: voucher_deductions voucher_deductions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_deductions
    ADD CONSTRAINT voucher_deductions_pkey PRIMARY KEY (id);


--
-- Name: vouchers vouchers_legacy_voucher_no_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vouchers
    ADD CONSTRAINT vouchers_legacy_voucher_no_unique UNIQUE (legacy_voucher_no);


--
-- Name: vouchers vouchers_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vouchers
    ADD CONSTRAINT vouchers_pkey PRIMARY KEY (id);


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_pkey PRIMARY KEY (id);


--
-- Name: warehouse_manifest_line_items warehouse_manifest_line_items_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_line_items
    ADD CONSTRAINT warehouse_manifest_line_items_pkey PRIMARY KEY (id);


--
-- Name: warehouse_manifests warehouse_manifests_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifests
    ADD CONSTRAINT warehouse_manifests_pkey PRIMARY KEY (id);


--
-- Name: acc_banks_bank_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX acc_banks_bank_name_index ON public.acc_banks USING btree (bank_name);


--
-- Name: ar_ledger_items_ar_ledger_id_si_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledger_items_ar_ledger_id_si_number_index ON public.ar_ledger_items USING btree (ar_ledger_id, si_number);


--
-- Name: ar_ledger_items_ar_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledger_items_ar_user_id_index ON public.ar_ledger_items USING btree (ar_user_id);


--
-- Name: ar_ledger_items_customer_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledger_items_customer_code_index ON public.ar_ledger_items USING btree (customer_code);


--
-- Name: ar_ledger_items_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledger_items_pay_status_id_index ON public.ar_ledger_items USING btree (pay_status_id);


--
-- Name: ar_ledger_items_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledger_items_salesman_id_index ON public.ar_ledger_items USING btree (salesman_id);


--
-- Name: ar_ledger_items_si_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledger_items_si_number_index ON public.ar_ledger_items USING btree (si_number);


--
-- Name: ar_ledgers_cancelled_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledgers_cancelled_by_id_index ON public.ar_ledgers USING btree (cancelled_by_id);


--
-- Name: ar_ledgers_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledgers_doc_status_id_index ON public.ar_ledgers USING btree (doc_status_id);


--
-- Name: ar_ledgers_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledgers_posted_by_id_index ON public.ar_ledgers USING btree (posted_by_id);


--
-- Name: ar_ledgers_route_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_ledgers_route_id_index ON public.ar_ledgers USING btree (route_id);


--
-- Name: ar_payment_items_ar_payment_id_si_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_payment_items_ar_payment_id_si_number_index ON public.ar_payment_items USING btree (ar_payment_id, si_number);


--
-- Name: ar_payments_ar_ledger_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_payments_ar_ledger_id_index ON public.ar_payments USING btree (ar_ledger_id);


--
-- Name: ar_payments_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_payments_posted_by_id_index ON public.ar_payments USING btree (posted_by_id);


--
-- Name: ar_payments_remittance_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ar_payments_remittance_id_index ON public.ar_payments USING btree (remittance_id);


--
-- Name: audit_trails_action_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_trails_action_index ON public.audit_trails USING btree (action);


--
-- Name: audit_trails_auditable_type_auditable_id_action_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_trails_auditable_type_auditable_id_action_index ON public.audit_trails USING btree (auditable_type, auditable_id, action);


--
-- Name: audit_trails_created_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_trails_created_at_index ON public.audit_trails USING btree (created_at);


--
-- Name: audit_trails_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX audit_trails_user_id_index ON public.audit_trails USING btree (user_id);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: cashier_deposits_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cashier_deposits_doc_status_id_index ON public.cashier_deposits USING btree (doc_status_id);


--
-- Name: cashier_deposits_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cashier_deposits_posted_by_id_index ON public.cashier_deposits USING btree (posted_by_id);


--
-- Name: cashier_deposits_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cashier_deposits_printed_by_id_index ON public.cashier_deposits USING btree (printed_by_id);


--
-- Name: cashier_switchings_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cashier_switchings_doc_status_id_index ON public.cashier_switchings USING btree (doc_status_id);


--
-- Name: cashier_switchings_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cashier_switchings_posted_by_id_index ON public.cashier_switchings USING btree (posted_by_id);


--
-- Name: cashier_switchings_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cashier_switchings_printed_by_id_index ON public.cashier_switchings USING btree (printed_by_id);


--
-- Name: cheque_applications_ar_payment_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheque_applications_ar_payment_item_id_index ON public.cheque_applications USING btree (ar_payment_item_id);


--
-- Name: cheque_applications_cheque_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheque_applications_cheque_id_index ON public.cheque_applications USING btree (cheque_id);


--
-- Name: cheque_applications_sales_invoice_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheque_applications_sales_invoice_id_index ON public.cheque_applications USING btree (sales_invoice_id);


--
-- Name: cheques_cheque_no_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheques_cheque_no_index ON public.cheques USING btree (cheque_no);


--
-- Name: cheques_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheques_customer_id_index ON public.cheques USING btree (customer_id);


--
-- Name: cheques_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheques_doc_status_id_index ON public.cheques USING btree (doc_status_id);


--
-- Name: cheques_maturity_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheques_maturity_date_index ON public.cheques USING btree (maturity_date);


--
-- Name: cheques_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cheques_status_index ON public.cheques USING btree (status);


--
-- Name: cn_customers_legacy_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cn_customers_legacy_code_index ON public.cn_customers USING btree (legacy_code);


--
-- Name: cost_histories_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cost_histories_item_id_index ON public.cost_histories USING btree (item_id);


--
-- Name: cost_histories_updated_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cost_histories_updated_by_id_index ON public.cost_histories USING btree (updated_by_id);


--
-- Name: credit_memo_items_credit_memo_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memo_items_credit_memo_id_line_number_index ON public.credit_memo_items USING btree (credit_memo_id, line_number);


--
-- Name: credit_memo_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memo_items_item_id_index ON public.credit_memo_items USING btree (item_id);


--
-- Name: credit_memo_items_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memo_items_salesman_id_index ON public.credit_memo_items USING btree (salesman_id);


--
-- Name: credit_memo_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memo_items_supplier_id_index ON public.credit_memo_items USING btree (supplier_id);


--
-- Name: credit_memos_cm_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_cm_date_index ON public.credit_memos USING btree (cm_date);


--
-- Name: credit_memos_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_customer_group_id_index ON public.credit_memos USING btree (customer_group_id);


--
-- Name: credit_memos_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_customer_id_index ON public.credit_memos USING btree (customer_id);


--
-- Name: credit_memos_doc_status_id_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_doc_status_id_id_index ON public.credit_memos USING btree (doc_status_id, id DESC);


--
-- Name: credit_memos_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_doc_status_id_index ON public.credit_memos USING btree (doc_status_id);


--
-- Name: credit_memos_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_pay_status_id_index ON public.credit_memos USING btree (pay_status_id);


--
-- Name: credit_memos_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_salesman_id_index ON public.credit_memos USING btree (salesman_id);


--
-- Name: credit_memos_si_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_memos_si_number_index ON public.credit_memos USING btree (si_number);


--
-- Name: credit_note_items_credit_note_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_note_items_credit_note_id_index ON public.credit_note_items USING btree (credit_note_id);


--
-- Name: credit_notes_customer_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_notes_customer_code_index ON public.credit_notes USING btree (customer_code);


--
-- Name: credit_notes_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_notes_doc_status_id_index ON public.credit_notes USING btree (doc_status_id);


--
-- Name: credit_notes_legacy_doc_no_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX credit_notes_legacy_doc_no_index ON public.credit_notes USING btree (legacy_doc_no);


--
-- Name: customer_histories_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customer_histories_customer_id_index ON public.customer_histories USING btree (customer_id);


--
-- Name: customer_histories_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customer_histories_posted_by_id_index ON public.customer_histories USING btree (posted_by_id);


--
-- Name: customer_histories_transaction_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customer_histories_transaction_date_index ON public.customer_histories USING btree (transaction_date);


--
-- Name: customers_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customers_customer_group_id_index ON public.customers USING btree (customer_group_id);


--
-- Name: customers_customer_type_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customers_customer_type_id_index ON public.customers USING btree (customer_type_id);


--
-- Name: customers_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customers_name_index ON public.customers USING btree (name);


--
-- Name: customers_route_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customers_route_id_index ON public.customers USING btree (route_id);


--
-- Name: customers_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX customers_salesman_id_index ON public.customers USING btree (salesman_id);


--
-- Name: damage_memo_details_damage_memo_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memo_details_damage_memo_id_index ON public.damage_memo_details USING btree (damage_memo_id);


--
-- Name: damage_memo_details_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memo_details_item_id_index ON public.damage_memo_details USING btree (item_id);


--
-- Name: damage_memo_details_scanned_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memo_details_scanned_by_id_index ON public.damage_memo_details USING btree (scanned_by_id);


--
-- Name: damage_memo_items_damage_memo_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memo_items_damage_memo_id_line_number_index ON public.damage_memo_items USING btree (damage_memo_id, line_number);


--
-- Name: damage_memo_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memo_items_item_id_index ON public.damage_memo_items USING btree (item_id);


--
-- Name: damage_memo_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memo_items_supplier_id_index ON public.damage_memo_items USING btree (supplier_id);


--
-- Name: damage_memos_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memos_doc_date_index ON public.damage_memos USING btree (doc_date);


--
-- Name: damage_memos_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memos_doc_status_id_index ON public.damage_memos USING btree (doc_status_id);


--
-- Name: damage_memos_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memos_pay_status_id_index ON public.damage_memos USING btree (pay_status_id);


--
-- Name: damage_memos_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memos_posted_by_id_index ON public.damage_memos USING btree (posted_by_id);


--
-- Name: damage_memos_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX damage_memos_printed_by_id_index ON public.damage_memos USING btree (printed_by_id);


--
-- Name: delivery_entries_vendor_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX delivery_entries_vendor_id_index ON public.delivery_entries USING btree (vendor_id);


--
-- Name: delivery_infos_delivery_entry_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX delivery_infos_delivery_entry_id_index ON public.delivery_infos USING btree (delivery_entry_id);


--
-- Name: dispatch_clearing_credit_notes_credit_note_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX dispatch_clearing_credit_notes_credit_note_id_index ON public.dispatch_clearing_credit_notes USING btree (credit_note_id);


--
-- Name: dispatch_clearing_items_dispatch_clearing_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX dispatch_clearing_items_dispatch_clearing_id_index ON public.dispatch_clearing_items USING btree (dispatch_clearing_id);


--
-- Name: dispatch_clearing_items_dispatch_clearing_id_si_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX dispatch_clearing_items_dispatch_clearing_id_si_number_index ON public.dispatch_clearing_items USING btree (dispatch_clearing_id, si_number);


--
-- Name: dispatch_clearings_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX dispatch_clearings_doc_date_index ON public.dispatch_clearings USING btree (doc_date);


--
-- Name: dispatch_clearings_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX dispatch_clearings_posted_by_id_index ON public.dispatch_clearings USING btree (posted_by_id);


--
-- Name: dispatch_clearings_team_lead_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX dispatch_clearings_team_lead_id_index ON public.dispatch_clearings USING btree (team_lead_id);


--
-- Name: invoice_terms_term_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX invoice_terms_term_code_index ON public.invoice_terms USING btree (term_code);


--
-- Name: item_histories_created_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX item_histories_created_by_id_index ON public.item_histories USING btree (created_by_id);


--
-- Name: item_histories_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX item_histories_item_id_index ON public.item_histories USING btree (item_id);


--
-- Name: item_histories_movement_type_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX item_histories_movement_type_id_index ON public.item_histories USING btree (movement_type_id);


--
-- Name: item_histories_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX item_histories_posted_by_id_index ON public.item_histories USING btree (posted_by_id);


--
-- Name: item_histories_source_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX item_histories_source_idx ON public.item_histories USING btree (source_type, source_id);


--
-- Name: item_histories_transaction_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX item_histories_transaction_date_index ON public.item_histories USING btree (transaction_date);


--
-- Name: items_category_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_category_id_index ON public.items USING btree (category_id);


--
-- Name: items_classification_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_classification_id_index ON public.items USING btree (classification_id);


--
-- Name: items_cs_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_cs_code_index ON public.items USING btree (case_barcode);


--
-- Name: items_department_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_department_id_index ON public.items USING btree (department_id);


--
-- Name: items_description_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_description_index ON public.items USING btree (description);


--
-- Name: items_last_adjusted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_last_adjusted_by_id_index ON public.items USING btree (last_adjusted_by_id);


--
-- Name: items_last_delivered_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_last_delivered_by_id_index ON public.items USING btree (last_delivered_by_id);


--
-- Name: items_last_inventory_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_last_inventory_by_id_index ON public.items USING btree (last_inventory_by_id);


--
-- Name: items_last_sold_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_last_sold_by_id_index ON public.items USING btree (last_sold_by_id);


--
-- Name: items_lookup_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_lookup_code_index ON public.items USING btree (lookup_code);


--
-- Name: items_pc_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_pc_code_index ON public.items USING btree (piece_barcode);


--
-- Name: items_short_description_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_short_description_index ON public.items USING btree (short_description);


--
-- Name: items_sub_category_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_sub_category_id_index ON public.items USING btree (sub_category_id);


--
-- Name: items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_supplier_id_index ON public.items USING btree (supplier_id);


--
-- Name: items_wh_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX items_wh_code_index ON public.items USING btree (whole_barcode);


--
-- Name: jobs_queue_reserved_at_available_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_reserved_at_available_at_index ON public.jobs USING btree (queue, reserved_at, available_at);


--
-- Name: journal_lines_account_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX journal_lines_account_code_index ON public.journal_lines USING btree (account_code);


--
-- Name: journal_lines_journal_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX journal_lines_journal_id_index ON public.journal_lines USING btree (journal_id);


--
-- Name: journals_voucher_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX journals_voucher_id_index ON public.journals USING btree (voucher_id);


--
-- Name: location_transfer_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX location_transfer_items_item_id_index ON public.location_transfer_items USING btree (item_id);


--
-- Name: location_transfer_items_location_transfer_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX location_transfer_items_location_transfer_id_line_number_index ON public.location_transfer_items USING btree (location_transfer_id, line_number);


--
-- Name: location_transfer_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX location_transfer_items_supplier_id_index ON public.location_transfer_items USING btree (supplier_id);


--
-- Name: location_transfers_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX location_transfers_doc_date_index ON public.location_transfers USING btree (doc_date);


--
-- Name: location_transfers_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX location_transfers_doc_status_id_index ON public.location_transfers USING btree (doc_status_id);


--
-- Name: location_transfers_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX location_transfers_posted_by_id_index ON public.location_transfers USING btree (posted_by_id);


--
-- Name: location_transfers_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX location_transfers_printed_by_id_index ON public.location_transfers USING btree (printed_by_id);


--
-- Name: misc_stock_in_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_in_items_item_id_index ON public.misc_stock_in_items USING btree (item_id);


--
-- Name: misc_stock_in_items_misc_stock_in_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_in_items_misc_stock_in_id_line_number_index ON public.misc_stock_in_items USING btree (misc_stock_in_id, line_number);


--
-- Name: misc_stock_in_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_in_items_supplier_id_index ON public.misc_stock_in_items USING btree (supplier_id);


--
-- Name: misc_stock_ins_branch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_ins_branch_id_index ON public.misc_stock_ins USING btree (branch_id);


--
-- Name: misc_stock_ins_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_ins_doc_date_index ON public.misc_stock_ins USING btree (doc_date);


--
-- Name: misc_stock_ins_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_ins_doc_status_id_index ON public.misc_stock_ins USING btree (doc_status_id);


--
-- Name: misc_stock_ins_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_ins_posted_by_id_index ON public.misc_stock_ins USING btree (posted_by_id);


--
-- Name: misc_stock_ins_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_ins_printed_by_id_index ON public.misc_stock_ins USING btree (printed_by_id);


--
-- Name: misc_stock_ins_sent_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_ins_sent_by_id_index ON public.misc_stock_ins USING btree (sent_by_id);


--
-- Name: misc_stock_out_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_out_items_item_id_index ON public.misc_stock_out_items USING btree (item_id);


--
-- Name: misc_stock_out_items_misc_stock_out_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_out_items_misc_stock_out_id_line_number_index ON public.misc_stock_out_items USING btree (misc_stock_out_id, line_number);


--
-- Name: misc_stock_out_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_out_items_supplier_id_index ON public.misc_stock_out_items USING btree (supplier_id);


--
-- Name: misc_stock_outs_branch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_outs_branch_id_index ON public.misc_stock_outs USING btree (branch_id);


--
-- Name: misc_stock_outs_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_outs_doc_date_index ON public.misc_stock_outs USING btree (doc_date);


--
-- Name: misc_stock_outs_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_outs_doc_status_id_index ON public.misc_stock_outs USING btree (doc_status_id);


--
-- Name: misc_stock_outs_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_outs_posted_by_id_index ON public.misc_stock_outs USING btree (posted_by_id);


--
-- Name: misc_stock_outs_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_outs_printed_by_id_index ON public.misc_stock_outs USING btree (printed_by_id);


--
-- Name: misc_stock_outs_sent_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX misc_stock_outs_sent_by_id_index ON public.misc_stock_outs USING btree (sent_by_id);


--
-- Name: order_slip_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slip_items_item_id_index ON public.order_slip_items USING btree (item_id);


--
-- Name: order_slip_items_order_slip_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slip_items_order_slip_id_index ON public.order_slip_items USING btree (order_slip_id);


--
-- Name: order_slip_items_order_slip_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slip_items_order_slip_id_line_number_index ON public.order_slip_items USING btree (order_slip_id, line_number);


--
-- Name: order_slip_items_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slip_items_salesman_id_index ON public.order_slip_items USING btree (salesman_id);


--
-- Name: order_slip_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slip_items_supplier_id_index ON public.order_slip_items USING btree (supplier_id);


--
-- Name: order_slips_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slips_customer_group_id_index ON public.order_slips USING btree (customer_group_id);


--
-- Name: order_slips_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slips_customer_id_index ON public.order_slips USING btree (customer_id);


--
-- Name: order_slips_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slips_doc_status_id_index ON public.order_slips USING btree (doc_status_id);


--
-- Name: order_slips_os_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slips_os_date_index ON public.order_slips USING btree (os_date);


--
-- Name: order_slips_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slips_pay_status_id_index ON public.order_slips USING btree (pay_status_id);


--
-- Name: order_slips_ref_no_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slips_ref_no_index ON public.order_slips USING btree (ref_no);


--
-- Name: order_slips_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX order_slips_salesman_id_index ON public.order_slips USING btree (salesman_id);


--
-- Name: payees_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payees_name_index ON public.payees USING btree (name);


--
-- Name: payment_remittance_items_payment_remittance_id_line_number_inde; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payment_remittance_items_payment_remittance_id_line_number_inde ON public.payment_remittance_items USING btree (payment_remittance_id, line_number);


--
-- Name: payment_remittances_doc_status_id_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payment_remittances_doc_status_id_id_index ON public.payment_remittances USING btree (doc_status_id, id DESC);


--
-- Name: payment_remittances_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payment_remittances_doc_status_id_index ON public.payment_remittances USING btree (doc_status_id);


--
-- Name: payment_remittances_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payment_remittances_posted_by_id_index ON public.payment_remittances USING btree (posted_by_id);


--
-- Name: payment_remittances_pr_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payment_remittances_pr_date_index ON public.payment_remittances USING btree (pr_date);


--
-- Name: payment_remittances_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payment_remittances_printed_by_id_index ON public.payment_remittances USING btree (printed_by_id);


--
-- Name: payment_remittances_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX payment_remittances_salesman_id_index ON public.payment_remittances USING btree (salesman_id);


--
-- Name: permissions_group_resource_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX permissions_group_resource_index ON public.permissions USING btree ("group", resource);


--
-- Name: personal_access_tokens_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_expires_at_index ON public.personal_access_tokens USING btree (expires_at);


--
-- Name: personal_access_tokens_tokenable_type_tokenable_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON public.personal_access_tokens USING btree (tokenable_type, tokenable_id);


--
-- Name: physical_inventories_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventories_doc_date_index ON public.physical_inventories USING btree (doc_date);


--
-- Name: physical_inventories_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventories_doc_status_id_index ON public.physical_inventories USING btree (doc_status_id);


--
-- Name: physical_inventories_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventories_posted_by_id_index ON public.physical_inventories USING btree (posted_by_id);


--
-- Name: physical_inventories_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventories_printed_by_id_index ON public.physical_inventories USING btree (printed_by_id);


--
-- Name: physical_inventories_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventories_supplier_id_index ON public.physical_inventories USING btree (supplier_id);


--
-- Name: physical_inventory_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventory_items_item_id_index ON public.physical_inventory_items USING btree (item_id);


--
-- Name: physical_inventory_items_physical_inventory_id_line_number_inde; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventory_items_physical_inventory_id_line_number_inde ON public.physical_inventory_items USING btree (physical_inventory_id, line_number);


--
-- Name: physical_inventory_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX physical_inventory_items_supplier_id_index ON public.physical_inventory_items USING btree (supplier_id);


--
-- Name: picklist_lines_order_slip_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklist_lines_order_slip_id_index ON public.picklist_lines USING btree (order_slip_id);


--
-- Name: picklist_lines_picklist_id_order_slip_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklist_lines_picklist_id_order_slip_id_index ON public.picklist_lines USING btree (picklist_id, order_slip_id);


--
-- Name: picklist_lines_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklist_lines_salesman_id_index ON public.picklist_lines USING btree (salesman_id);


--
-- Name: picklist_scan_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklist_scan_items_item_id_index ON public.picklist_scan_items USING btree (item_id);


--
-- Name: picklist_scan_items_picklist_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklist_scan_items_picklist_id_index ON public.picklist_scan_items USING btree (picklist_id);


--
-- Name: picklist_scan_items_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklist_scan_items_salesman_id_index ON public.picklist_scan_items USING btree (salesman_id);


--
-- Name: picklists_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_customer_group_id_index ON public.picklists USING btree (customer_group_id);


--
-- Name: picklists_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_customer_id_index ON public.picklists USING btree (customer_id);


--
-- Name: picklists_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_doc_status_id_index ON public.picklists USING btree (doc_status_id);


--
-- Name: picklists_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_pay_status_id_index ON public.picklists USING btree (pay_status_id);


--
-- Name: picklists_picklist_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_picklist_date_index ON public.picklists USING btree (picklist_date);


--
-- Name: picklists_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_posted_by_id_index ON public.picklists USING btree (posted_by_id);


--
-- Name: picklists_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_printed_by_id_index ON public.picklists USING btree (printed_by_id);


--
-- Name: picklists_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_salesman_id_index ON public.picklists USING btree (salesman_id);


--
-- Name: picklists_team_lead_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX picklists_team_lead_id_index ON public.picklists USING btree (team_lead_id);


--
-- Name: pickup_authorities_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_customer_group_id_index ON public.pickup_authorities USING btree (customer_group_id);


--
-- Name: pickup_authorities_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_customer_id_index ON public.pickup_authorities USING btree (customer_id);


--
-- Name: pickup_authorities_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_doc_date_index ON public.pickup_authorities USING btree (doc_date);


--
-- Name: pickup_authorities_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_doc_status_id_index ON public.pickup_authorities USING btree (doc_status_id);


--
-- Name: pickup_authorities_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_pay_status_id_index ON public.pickup_authorities USING btree (pay_status_id);


--
-- Name: pickup_authorities_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_posted_by_id_index ON public.pickup_authorities USING btree (posted_by_id);


--
-- Name: pickup_authorities_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_printed_by_id_index ON public.pickup_authorities USING btree (printed_by_id);


--
-- Name: pickup_authorities_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authorities_salesman_id_index ON public.pickup_authorities USING btree (salesman_id);


--
-- Name: pickup_authority_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authority_items_item_id_index ON public.pickup_authority_items USING btree (item_id);


--
-- Name: pickup_authority_items_pickup_authority_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authority_items_pickup_authority_id_line_number_index ON public.pickup_authority_items USING btree (pickup_authority_id, line_number);


--
-- Name: pickup_authority_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX pickup_authority_items_supplier_id_index ON public.pickup_authority_items USING btree (supplier_id);


--
-- Name: programs_site_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX programs_site_code_index ON public.programs USING btree (site_code);


--
-- Name: purchase_order_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_order_items_item_id_index ON public.purchase_order_items USING btree (item_id);


--
-- Name: purchase_order_items_purchase_order_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_order_items_purchase_order_id_line_number_index ON public.purchase_order_items USING btree (purchase_order_id, line_number);


--
-- Name: purchase_order_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_order_items_supplier_id_index ON public.purchase_order_items USING btree (supplier_id);


--
-- Name: purchase_orders_branch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_orders_branch_id_index ON public.purchase_orders USING btree (branch_id);


--
-- Name: purchase_orders_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_orders_doc_date_index ON public.purchase_orders USING btree (doc_date);


--
-- Name: purchase_orders_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_orders_doc_status_id_index ON public.purchase_orders USING btree (doc_status_id);


--
-- Name: purchase_orders_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_orders_pay_status_id_index ON public.purchase_orders USING btree (pay_status_id);


--
-- Name: purchase_orders_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_orders_posted_by_id_index ON public.purchase_orders USING btree (posted_by_id);


--
-- Name: purchase_orders_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX purchase_orders_printed_by_id_index ON public.purchase_orders USING btree (printed_by_id);


--
-- Name: return_credit_notes_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX return_credit_notes_customer_id_index ON public.return_credit_notes USING btree (customer_id);


--
-- Name: return_credit_notes_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX return_credit_notes_doc_status_id_index ON public.return_credit_notes USING btree (doc_status_id);


--
-- Name: return_credit_notes_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX return_credit_notes_pay_status_id_index ON public.return_credit_notes USING btree (pay_status_id);


--
-- Name: sales_invoice_archives_ar_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_ar_user_id_index ON public.sales_invoice_archives USING btree (ar_user_id);


--
-- Name: sales_invoice_archives_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_customer_group_id_index ON public.sales_invoice_archives USING btree (customer_group_id);


--
-- Name: sales_invoice_archives_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_customer_id_index ON public.sales_invoice_archives USING btree (customer_id);


--
-- Name: sales_invoice_archives_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_discount_tag_id_index ON public.sales_invoice_archives USING btree (discount_tag_id);


--
-- Name: sales_invoice_archives_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_doc_status_id_index ON public.sales_invoice_archives USING btree (doc_status_id);


--
-- Name: sales_invoice_archives_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_pay_status_id_index ON public.sales_invoice_archives USING btree (pay_status_id);


--
-- Name: sales_invoice_archives_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_posted_by_id_index ON public.sales_invoice_archives USING btree (posted_by_id);


--
-- Name: sales_invoice_archives_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_printed_by_id_index ON public.sales_invoice_archives USING btree (printed_by_id);


--
-- Name: sales_invoice_archives_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_salesman_id_index ON public.sales_invoice_archives USING btree (salesman_id);


--
-- Name: sales_invoice_archives_si_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_archives_si_number_index ON public.sales_invoice_archives USING btree (si_number);


--
-- Name: sales_invoice_item_extensions_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_item_extensions_discount_tag_id_index ON public.sales_invoice_item_extensions USING btree (discount_tag_id);


--
-- Name: sales_invoice_item_extensions_sales_invoice_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_item_extensions_sales_invoice_item_id_index ON public.sales_invoice_item_extensions USING btree (sales_invoice_item_id);


--
-- Name: sales_invoice_item_extensions_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_item_extensions_supplier_id_index ON public.sales_invoice_item_extensions USING btree (supplier_id);


--
-- Name: sales_invoice_items_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_items_discount_tag_id_index ON public.sales_invoice_items USING btree (discount_tag_id);


--
-- Name: sales_invoice_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_items_item_id_index ON public.sales_invoice_items USING btree (item_id);


--
-- Name: sales_invoice_items_sales_invoice_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_items_sales_invoice_id_index ON public.sales_invoice_items USING btree (sales_invoice_id);


--
-- Name: sales_invoice_items_sales_invoice_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_items_sales_invoice_id_line_number_index ON public.sales_invoice_items USING btree (sales_invoice_id, line_number);


--
-- Name: sales_invoice_items_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_items_salesman_id_index ON public.sales_invoice_items USING btree (salesman_id);


--
-- Name: sales_invoice_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoice_items_supplier_id_index ON public.sales_invoice_items USING btree (supplier_id);


--
-- Name: sales_invoices_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_customer_group_id_index ON public.sales_invoices USING btree (customer_group_id);


--
-- Name: sales_invoices_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_customer_id_index ON public.sales_invoices USING btree (customer_id);


--
-- Name: sales_invoices_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_discount_tag_id_index ON public.sales_invoices USING btree (discount_tag_id);


--
-- Name: sales_invoices_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_doc_date_index ON public.sales_invoices USING btree (doc_date);


--
-- Name: sales_invoices_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_doc_status_id_index ON public.sales_invoices USING btree (doc_status_id);


--
-- Name: sales_invoices_os_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_os_number_index ON public.sales_invoices USING btree (os_number);


--
-- Name: sales_invoices_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_pay_status_id_index ON public.sales_invoices USING btree (pay_status_id);


--
-- Name: sales_invoices_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_salesman_id_index ON public.sales_invoices USING btree (salesman_id);


--
-- Name: sales_invoices_si_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_si_date_index ON public.sales_invoices USING btree (si_date);


--
-- Name: sales_invoices_si_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sales_invoices_si_number_index ON public.sales_invoices USING btree (si_number);


--
-- Name: salesman_phones_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX salesman_phones_salesman_id_index ON public.salesman_phones USING btree (salesman_id);


--
-- Name: salesmen_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX salesmen_name_index ON public.salesmen USING btree (name);


--
-- Name: salesmen_nature_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX salesmen_nature_index ON public.salesmen USING btree (nature);


--
-- Name: salesmen_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX salesmen_type_index ON public.salesmen USING btree (type);


--
-- Name: scan_invoice_outstandings_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_outstandings_discount_tag_id_index ON public.scan_invoice_outstandings USING btree (discount_tag_id);


--
-- Name: scan_invoice_outstandings_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_outstandings_item_id_index ON public.scan_invoice_outstandings USING btree (item_id);


--
-- Name: scan_invoice_outstandings_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_outstandings_salesman_id_index ON public.scan_invoice_outstandings USING btree (salesman_id);


--
-- Name: scan_invoice_outstandings_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_outstandings_supplier_id_index ON public.scan_invoice_outstandings USING btree (supplier_id);


--
-- Name: scan_invoice_pending_items_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_pending_items_customer_group_id_index ON public.scan_invoice_pending_items USING btree (customer_group_id);


--
-- Name: scan_invoice_pending_items_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_pending_items_doc_status_id_index ON public.scan_invoice_pending_items USING btree (doc_status_id);


--
-- Name: scan_invoice_pending_items_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_pending_items_pay_status_id_index ON public.scan_invoice_pending_items USING btree (pay_status_id);


--
-- Name: scan_invoice_pending_items_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_pending_items_salesman_id_index ON public.scan_invoice_pending_items USING btree (salesman_id);


--
-- Name: scan_invoice_return_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_return_items_item_id_index ON public.scan_invoice_return_items USING btree (item_id);


--
-- Name: scan_invoice_return_items_scan_invoice_return_id_line_number_in; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_return_items_scan_invoice_return_id_line_number_in ON public.scan_invoice_return_items USING btree (scan_invoice_return_id, line_number);


--
-- Name: scan_invoice_return_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_return_items_supplier_id_index ON public.scan_invoice_return_items USING btree (supplier_id);


--
-- Name: scan_invoice_returns_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_returns_customer_group_id_index ON public.scan_invoice_returns USING btree (customer_group_id);


--
-- Name: scan_invoice_returns_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_returns_customer_id_index ON public.scan_invoice_returns USING btree (customer_id);


--
-- Name: scan_invoice_returns_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_returns_doc_status_id_index ON public.scan_invoice_returns USING btree (doc_status_id);


--
-- Name: scan_invoice_returns_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_returns_pay_status_id_index ON public.scan_invoice_returns USING btree (pay_status_id);


--
-- Name: scan_invoice_returns_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_returns_posted_by_id_index ON public.scan_invoice_returns USING btree (posted_by_id);


--
-- Name: scan_invoice_returns_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_returns_printed_by_id_index ON public.scan_invoice_returns USING btree (printed_by_id);


--
-- Name: scan_invoice_returns_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX scan_invoice_returns_salesman_id_index ON public.scan_invoice_returns USING btree (salesman_id);


--
-- Name: servicing_order_lines_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_order_lines_item_id_index ON public.servicing_order_lines USING btree (item_id);


--
-- Name: servicing_order_lines_servicing_order_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_order_lines_servicing_order_id_line_number_index ON public.servicing_order_lines USING btree (servicing_order_id, line_number);


--
-- Name: servicing_order_lines_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_order_lines_supplier_id_index ON public.servicing_order_lines USING btree (supplier_id);


--
-- Name: servicing_orders_customer_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_customer_id_index ON public.servicing_orders USING btree (customer_id);


--
-- Name: servicing_orders_dm_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_dm_date_index ON public.servicing_orders USING btree (dm_date);


--
-- Name: servicing_orders_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_doc_status_id_index ON public.servicing_orders USING btree (doc_status_id);


--
-- Name: servicing_orders_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_pay_status_id_index ON public.servicing_orders USING btree (pay_status_id);


--
-- Name: servicing_orders_ref_no_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_ref_no_index ON public.servicing_orders USING btree (ref_no);


--
-- Name: servicing_orders_source_completed_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_source_completed_at_index ON public.servicing_orders USING btree (source, completed_at);


--
-- Name: servicing_orders_source_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_source_doc_status_id_index ON public.servicing_orders USING btree (source, doc_status_id);


--
-- Name: servicing_orders_source_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_source_index ON public.servicing_orders USING btree (source);


--
-- Name: servicing_orders_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX servicing_orders_supplier_id_index ON public.servicing_orders USING btree (supplier_id);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: sms_bad_order_items_sms_message_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sms_bad_order_items_sms_message_id_index ON public.sms_bad_order_items USING btree (sms_message_id);


--
-- Name: sms_messages_dedup_hash_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sms_messages_dedup_hash_index ON public.sms_messages USING btree (dedup_hash);


--
-- Name: sms_messages_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sms_messages_salesman_id_index ON public.sms_messages USING btree (salesman_id);


--
-- Name: sms_messages_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sms_messages_status_index ON public.sms_messages USING btree (status);


--
-- Name: stock_adjustment_items_stock_adjustment_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_adjustment_items_stock_adjustment_id_line_number_index ON public.stock_adjustment_items USING btree (stock_adjustment_id, line_number);


--
-- Name: stock_adjustments_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_adjustments_doc_date_index ON public.stock_adjustments USING btree (doc_date);


--
-- Name: stock_adjustments_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_adjustments_doc_status_id_index ON public.stock_adjustments USING btree (doc_status_id);


--
-- Name: stock_adjustments_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_adjustments_posted_by_id_index ON public.stock_adjustments USING btree (posted_by_id);


--
-- Name: stock_adjustments_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_adjustments_printed_by_id_index ON public.stock_adjustments USING btree (printed_by_id);


--
-- Name: stock_locations_legacy_item_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_locations_legacy_item_code_index ON public.stock_locations USING btree (legacy_item_code);


--
-- Name: stock_locations_legacy_location_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_locations_legacy_location_index ON public.stock_locations USING btree (legacy_location);


--
-- Name: stock_receiving_batches_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receiving_batches_item_id_index ON public.stock_receiving_batches USING btree (item_id);


--
-- Name: stock_receiving_batches_stock_receiving_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receiving_batches_stock_receiving_id_index ON public.stock_receiving_batches USING btree (stock_receiving_id);


--
-- Name: stock_receiving_batches_stock_receiving_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receiving_batches_stock_receiving_id_line_number_index ON public.stock_receiving_batches USING btree (stock_receiving_id, line_number);


--
-- Name: stock_receiving_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receiving_items_item_id_index ON public.stock_receiving_items USING btree (item_id);


--
-- Name: stock_receiving_items_stock_receiving_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receiving_items_stock_receiving_id_line_number_index ON public.stock_receiving_items USING btree (stock_receiving_id, line_number);


--
-- Name: stock_receiving_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receiving_items_supplier_id_index ON public.stock_receiving_items USING btree (supplier_id);


--
-- Name: stock_receivings_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receivings_doc_status_id_index ON public.stock_receivings USING btree (doc_status_id);


--
-- Name: stock_receivings_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receivings_pay_status_id_index ON public.stock_receivings USING btree (pay_status_id);


--
-- Name: stock_receivings_rr_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX stock_receivings_rr_date_index ON public.stock_receivings USING btree (rr_date);


--
-- Name: supplier_histories_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX supplier_histories_posted_by_id_index ON public.supplier_histories USING btree (posted_by_id);


--
-- Name: supplier_histories_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX supplier_histories_supplier_id_index ON public.supplier_histories USING btree (supplier_id);


--
-- Name: supplier_histories_transaction_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX supplier_histories_transaction_date_index ON public.supplier_histories USING btree (transaction_date);


--
-- Name: suppliers_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX suppliers_name_index ON public.suppliers USING btree (name);


--
-- Name: team_leaders_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX team_leaders_name_index ON public.team_leaders USING btree (name);


--
-- Name: transfer_in_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_in_items_item_id_index ON public.transfer_in_items USING btree (item_id);


--
-- Name: transfer_in_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_in_items_supplier_id_index ON public.transfer_in_items USING btree (supplier_id);


--
-- Name: transfer_in_items_transfer_in_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_in_items_transfer_in_id_line_number_index ON public.transfer_in_items USING btree (transfer_in_id, line_number);


--
-- Name: transfer_ins_branch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_ins_branch_id_index ON public.transfer_ins USING btree (branch_id);


--
-- Name: transfer_ins_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_ins_doc_date_index ON public.transfer_ins USING btree (doc_date);


--
-- Name: transfer_ins_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_ins_doc_status_id_index ON public.transfer_ins USING btree (doc_status_id);


--
-- Name: transfer_ins_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_ins_posted_by_id_index ON public.transfer_ins USING btree (posted_by_id);


--
-- Name: transfer_ins_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_ins_printed_by_id_index ON public.transfer_ins USING btree (printed_by_id);


--
-- Name: transfer_ins_sent_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_ins_sent_by_id_index ON public.transfer_ins USING btree (sent_by_id);


--
-- Name: transfer_out_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_out_items_item_id_index ON public.transfer_out_items USING btree (item_id);


--
-- Name: transfer_out_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_out_items_supplier_id_index ON public.transfer_out_items USING btree (supplier_id);


--
-- Name: transfer_out_items_transfer_out_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_out_items_transfer_out_id_line_number_index ON public.transfer_out_items USING btree (transfer_out_id, line_number);


--
-- Name: transfer_outs_branch_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_outs_branch_id_index ON public.transfer_outs USING btree (branch_id);


--
-- Name: transfer_outs_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_outs_doc_date_index ON public.transfer_outs USING btree (doc_date);


--
-- Name: transfer_outs_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_outs_doc_status_id_index ON public.transfer_outs USING btree (doc_status_id);


--
-- Name: transfer_outs_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_outs_posted_by_id_index ON public.transfer_outs USING btree (posted_by_id);


--
-- Name: transfer_outs_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_outs_printed_by_id_index ON public.transfer_outs USING btree (printed_by_id);


--
-- Name: transfer_outs_sent_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX transfer_outs_sent_by_id_index ON public.transfer_outs USING btree (sent_by_id);


--
-- Name: value_point_items_value_point_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX value_point_items_value_point_id_line_number_index ON public.value_point_items USING btree (value_point_id, line_number);


--
-- Name: value_points_customer_value_card_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX value_points_customer_value_card_id_index ON public.value_points USING btree (customer_value_card_id);


--
-- Name: value_points_reference_type_reference_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX value_points_reference_type_reference_id_index ON public.value_points USING btree (reference_type, reference_id);


--
-- Name: value_points_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX value_points_type_index ON public.value_points USING btree (type);


--
-- Name: van_loading_lines_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_lines_discount_tag_id_index ON public.van_loading_lines USING btree (discount_tag_id);


--
-- Name: van_loading_lines_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_lines_item_id_index ON public.van_loading_lines USING btree (item_id);


--
-- Name: van_loading_lines_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_lines_salesman_id_index ON public.van_loading_lines USING btree (salesman_id);


--
-- Name: van_loading_lines_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_lines_supplier_id_index ON public.van_loading_lines USING btree (supplier_id);


--
-- Name: van_loading_lines_van_loading_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_lines_van_loading_id_line_number_index ON public.van_loading_lines USING btree (van_loading_id, line_number);


--
-- Name: van_loading_returns_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_returns_discount_tag_id_index ON public.van_loading_returns USING btree (discount_tag_id);


--
-- Name: van_loading_returns_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_returns_item_id_index ON public.van_loading_returns USING btree (item_id);


--
-- Name: van_loading_returns_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_returns_salesman_id_index ON public.van_loading_returns USING btree (salesman_id);


--
-- Name: van_loading_returns_van_loading_id_line_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loading_returns_van_loading_id_line_number_index ON public.van_loading_returns USING btree (van_loading_id, line_number);


--
-- Name: van_loadings_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loadings_customer_group_id_index ON public.van_loadings USING btree (customer_group_id);


--
-- Name: van_loadings_delivery_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loadings_delivery_date_index ON public.van_loadings USING btree (delivery_date);


--
-- Name: van_loadings_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loadings_pay_status_id_index ON public.van_loadings USING btree (pay_status_id);


--
-- Name: van_loadings_posted_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loadings_posted_by_id_index ON public.van_loadings USING btree (posted_by_id);


--
-- Name: van_loadings_printed_by_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loadings_printed_by_id_index ON public.van_loadings USING btree (printed_by_id);


--
-- Name: van_loadings_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loadings_salesman_id_index ON public.van_loadings USING btree (salesman_id);


--
-- Name: van_loadings_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX van_loadings_status_index ON public.van_loadings USING btree (status);


--
-- Name: vendor_invoices_invoice_no_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vendor_invoices_invoice_no_index ON public.vendor_invoices USING btree (invoice_no);


--
-- Name: vendor_invoices_vendor_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vendor_invoices_vendor_id_index ON public.vendor_invoices USING btree (vendor_id);


--
-- Name: vendor_invoices_voucher_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vendor_invoices_voucher_id_index ON public.vendor_invoices USING btree (voucher_id);


--
-- Name: voucher_accounts_account_code_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX voucher_accounts_account_code_index ON public.voucher_accounts USING btree (account_code);


--
-- Name: voucher_accounts_voucher_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX voucher_accounts_voucher_id_index ON public.voucher_accounts USING btree (voucher_id);


--
-- Name: voucher_adjustments_nature_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX voucher_adjustments_nature_id_index ON public.voucher_adjustments USING btree (nature_id);


--
-- Name: voucher_adjustments_voucher_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX voucher_adjustments_voucher_id_index ON public.voucher_adjustments USING btree (voucher_id);


--
-- Name: voucher_deductions_nature_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX voucher_deductions_nature_id_index ON public.voucher_deductions USING btree (nature_id);


--
-- Name: voucher_deductions_voucher_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX voucher_deductions_voucher_id_index ON public.voucher_deductions USING btree (voucher_id);


--
-- Name: vouchers_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vouchers_doc_status_id_index ON public.vouchers USING btree (doc_status_id);


--
-- Name: vouchers_vendor_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX vouchers_vendor_id_index ON public.vouchers USING btree (vendor_id);


--
-- Name: warehouse_manifest_documents_customer_group_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_customer_group_id_index ON public.warehouse_manifest_documents USING btree (customer_group_id);


--
-- Name: warehouse_manifest_documents_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_discount_tag_id_index ON public.warehouse_manifest_documents USING btree (discount_tag_id);


--
-- Name: warehouse_manifest_documents_doc_date_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_doc_date_index ON public.warehouse_manifest_documents USING btree (doc_date);


--
-- Name: warehouse_manifest_documents_doc_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_doc_status_id_index ON public.warehouse_manifest_documents USING btree (doc_status_id);


--
-- Name: warehouse_manifest_documents_os_number_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_os_number_index ON public.warehouse_manifest_documents USING btree (os_number);


--
-- Name: warehouse_manifest_documents_pay_status_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_pay_status_id_index ON public.warehouse_manifest_documents USING btree (pay_status_id);


--
-- Name: warehouse_manifest_documents_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_salesman_id_index ON public.warehouse_manifest_documents USING btree (salesman_id);


--
-- Name: warehouse_manifest_documents_warehouse_manifest_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_documents_warehouse_manifest_id_index ON public.warehouse_manifest_documents USING btree (warehouse_manifest_id);


--
-- Name: warehouse_manifest_line_items_discount_tag_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_line_items_discount_tag_id_index ON public.warehouse_manifest_line_items USING btree (discount_tag_id);


--
-- Name: warehouse_manifest_line_items_doc_no_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_line_items_doc_no_index ON public.warehouse_manifest_line_items USING btree (doc_no);


--
-- Name: warehouse_manifest_line_items_item_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_line_items_item_id_index ON public.warehouse_manifest_line_items USING btree (item_id);


--
-- Name: warehouse_manifest_line_items_salesman_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_line_items_salesman_id_index ON public.warehouse_manifest_line_items USING btree (salesman_id);


--
-- Name: warehouse_manifest_line_items_supplier_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_line_items_supplier_id_index ON public.warehouse_manifest_line_items USING btree (supplier_id);


--
-- Name: warehouse_manifest_line_items_wrr_no_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifest_line_items_wrr_no_index ON public.warehouse_manifest_line_items USING btree (wrr_no);


--
-- Name: warehouse_manifests_team_lead_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX warehouse_manifests_team_lead_id_index ON public.warehouse_manifests USING btree (team_lead_id);


--
-- Name: add_ons add_ons_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.add_ons
    ADD CONSTRAINT add_ons_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: ar_codes ar_codes_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_codes
    ADD CONSTRAINT ar_codes_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: ar_ledger_items ar_ledger_items_ar_ledger_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_ar_ledger_id_foreign FOREIGN KEY (ar_ledger_id) REFERENCES public.ar_ledgers(id) ON DELETE CASCADE;


--
-- Name: ar_ledger_items ar_ledger_items_ar_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_ar_user_id_foreign FOREIGN KEY (ar_user_id) REFERENCES public.users(id);


--
-- Name: ar_ledger_items ar_ledger_items_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: ar_ledger_items ar_ledger_items_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: ar_ledger_items ar_ledger_items_sales_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_sales_invoice_id_foreign FOREIGN KEY (sales_invoice_id) REFERENCES public.sales_invoices(id) ON DELETE SET NULL;


--
-- Name: ar_ledger_items ar_ledger_items_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: ar_ledger_items ar_ledger_items_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledger_items
    ADD CONSTRAINT ar_ledger_items_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: ar_ledgers ar_ledgers_cancelled_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers
    ADD CONSTRAINT ar_ledgers_cancelled_by_id_foreign FOREIGN KEY (cancelled_by_id) REFERENCES public.users(id);


--
-- Name: ar_ledgers ar_ledgers_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers
    ADD CONSTRAINT ar_ledgers_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: ar_ledgers ar_ledgers_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers
    ADD CONSTRAINT ar_ledgers_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: ar_ledgers ar_ledgers_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers
    ADD CONSTRAINT ar_ledgers_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: ar_ledgers ar_ledgers_route_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers
    ADD CONSTRAINT ar_ledgers_route_id_foreign FOREIGN KEY (route_id) REFERENCES public.routes(id);


--
-- Name: ar_ledgers ar_ledgers_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_ledgers
    ADD CONSTRAINT ar_ledgers_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: ar_payment_items ar_payment_items_ar_payment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payment_items
    ADD CONSTRAINT ar_payment_items_ar_payment_id_foreign FOREIGN KEY (ar_payment_id) REFERENCES public.ar_payments(id) ON DELETE CASCADE;


--
-- Name: ar_payment_items ar_payment_items_sales_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payment_items
    ADD CONSTRAINT ar_payment_items_sales_invoice_id_foreign FOREIGN KEY (sales_invoice_id) REFERENCES public.sales_invoices(id) ON DELETE SET NULL;


--
-- Name: ar_payments ar_payments_ar_ledger_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments
    ADD CONSTRAINT ar_payments_ar_ledger_id_foreign FOREIGN KEY (ar_ledger_id) REFERENCES public.ar_ledgers(id) ON DELETE SET NULL;


--
-- Name: ar_payments ar_payments_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments
    ADD CONSTRAINT ar_payments_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: ar_payments ar_payments_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments
    ADD CONSTRAINT ar_payments_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: ar_payments ar_payments_remittance_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments
    ADD CONSTRAINT ar_payments_remittance_id_foreign FOREIGN KEY (remittance_id) REFERENCES public.payment_remittances(id) ON DELETE SET NULL;


--
-- Name: ar_payments ar_payments_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments
    ADD CONSTRAINT ar_payments_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: ar_payments ar_payments_verified_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ar_payments
    ADD CONSTRAINT ar_payments_verified_by_id_foreign FOREIGN KEY (verified_by_id) REFERENCES public.users(id);


--
-- Name: areas areas_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.areas
    ADD CONSTRAINT areas_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: audit_trails audit_trails_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.audit_trails
    ADD CONSTRAINT audit_trails_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: bad_order_types bad_order_types_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.bad_order_types
    ADD CONSTRAINT bad_order_types_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: banks banks_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.banks
    ADD CONSTRAINT banks_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: branches branches_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.branches
    ADD CONSTRAINT branches_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: cash_denominations cash_denominations_payment_remittance_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cash_denominations
    ADD CONSTRAINT cash_denominations_payment_remittance_id_foreign FOREIGN KEY (payment_remittance_id) REFERENCES public.payment_remittances(id) ON DELETE CASCADE;


--
-- Name: cashier_deposits cashier_deposits_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_deposits
    ADD CONSTRAINT cashier_deposits_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: cashier_deposits cashier_deposits_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_deposits
    ADD CONSTRAINT cashier_deposits_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: cashier_deposits cashier_deposits_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_deposits
    ADD CONSTRAINT cashier_deposits_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: cashier_deposits cashier_deposits_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_deposits
    ADD CONSTRAINT cashier_deposits_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: cashier_deposits cashier_deposits_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_deposits
    ADD CONSTRAINT cashier_deposits_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: cashier_switchings cashier_switchings_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings
    ADD CONSTRAINT cashier_switchings_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: cashier_switchings cashier_switchings_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings
    ADD CONSTRAINT cashier_switchings_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: cashier_switchings cashier_switchings_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings
    ADD CONSTRAINT cashier_switchings_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: cashier_switchings cashier_switchings_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings
    ADD CONSTRAINT cashier_switchings_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: cashier_switchings cashier_switchings_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings
    ADD CONSTRAINT cashier_switchings_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: cashier_switchings cashier_switchings_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cashier_switchings
    ADD CONSTRAINT cashier_switchings_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: categories categories_classification_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_classification_id_foreign FOREIGN KEY (classification_id) REFERENCES public.classifications(id);


--
-- Name: categories categories_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categories
    ADD CONSTRAINT categories_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: cheque_applications cheque_applications_ar_payment_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheque_applications
    ADD CONSTRAINT cheque_applications_ar_payment_item_id_foreign FOREIGN KEY (ar_payment_item_id) REFERENCES public.ar_payment_items(id) ON DELETE CASCADE;


--
-- Name: cheque_applications cheque_applications_cheque_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheque_applications
    ADD CONSTRAINT cheque_applications_cheque_id_foreign FOREIGN KEY (cheque_id) REFERENCES public.cheques(id) ON DELETE CASCADE;


--
-- Name: cheque_applications cheque_applications_sales_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheque_applications
    ADD CONSTRAINT cheque_applications_sales_invoice_id_foreign FOREIGN KEY (sales_invoice_id) REFERENCES public.sales_invoices(id) ON DELETE SET NULL;


--
-- Name: cheques cheques_ar_payment_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_ar_payment_item_id_foreign FOREIGN KEY (ar_payment_item_id) REFERENCES public.ar_payment_items(id) ON DELETE SET NULL;


--
-- Name: cheques cheques_cashier_deposit_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_cashier_deposit_id_foreign FOREIGN KEY (cashier_deposit_id) REFERENCES public.cashier_deposits(id) ON DELETE SET NULL;


--
-- Name: cheques cheques_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: cheques cheques_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: cheques cheques_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id);


--
-- Name: cheques cheques_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: cheques cheques_replacement_cheque_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_replacement_cheque_id_foreign FOREIGN KEY (replacement_cheque_id) REFERENCES public.cheques(id) ON DELETE SET NULL;


--
-- Name: cheques cheques_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cheques
    ADD CONSTRAINT cheques_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: classifications classifications_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classifications
    ADD CONSTRAINT classifications_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: classifications classifications_department_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.classifications
    ADD CONSTRAINT classifications_department_id_foreign FOREIGN KEY (department_id) REFERENCES public.departments(id);


--
-- Name: cn_customers cn_customers_cn_location_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cn_customers
    ADD CONSTRAINT cn_customers_cn_location_id_foreign FOREIGN KEY (cn_location_id) REFERENCES public.cn_locations(id) ON DELETE SET NULL;


--
-- Name: companies companies_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: companies companies_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.companies
    ADD CONSTRAINT companies_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: cost_histories cost_histories_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cost_histories
    ADD CONSTRAINT cost_histories_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: cost_histories cost_histories_updated_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cost_histories
    ADD CONSTRAINT cost_histories_updated_by_id_foreign FOREIGN KEY (updated_by_id) REFERENCES public.users(id);


--
-- Name: credit_memo_items credit_memo_items_credit_memo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memo_items
    ADD CONSTRAINT credit_memo_items_credit_memo_id_foreign FOREIGN KEY (credit_memo_id) REFERENCES public.credit_memos(id) ON DELETE CASCADE;


--
-- Name: credit_memo_items credit_memo_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memo_items
    ADD CONSTRAINT credit_memo_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: credit_memo_items credit_memo_items_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memo_items
    ADD CONSTRAINT credit_memo_items_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: credit_memo_items credit_memo_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memo_items
    ADD CONSTRAINT credit_memo_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: credit_memos credit_memos_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: credit_memos credit_memos_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: credit_memos credit_memos_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: credit_memos credit_memos_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: credit_memos credit_memos_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: credit_memos credit_memos_pickup_authority_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_pickup_authority_id_foreign FOREIGN KEY (pickup_authority_id) REFERENCES public.pickup_authorities(id) ON DELETE SET NULL;


--
-- Name: credit_memos credit_memos_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: credit_memos credit_memos_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_memos
    ADD CONSTRAINT credit_memos_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: credit_note_items credit_note_items_credit_note_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_note_items
    ADD CONSTRAINT credit_note_items_credit_note_id_foreign FOREIGN KEY (credit_note_id) REFERENCES public.credit_notes(id) ON DELETE CASCADE;


--
-- Name: credit_notes credit_notes_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_notes
    ADD CONSTRAINT credit_notes_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: credit_notes credit_notes_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_notes
    ADD CONSTRAINT credit_notes_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: credit_notes credit_notes_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_notes
    ADD CONSTRAINT credit_notes_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: credit_notes credit_notes_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.credit_notes
    ADD CONSTRAINT credit_notes_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: customer_discounts customer_discounts_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_discounts
    ADD CONSTRAINT customer_discounts_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: customer_discounts customer_discounts_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_discounts
    ADD CONSTRAINT customer_discounts_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id) ON DELETE CASCADE;


--
-- Name: customer_discounts customer_discounts_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_discounts
    ADD CONSTRAINT customer_discounts_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: customer_discounts customer_discounts_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_discounts
    ADD CONSTRAINT customer_discounts_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: customer_groups customer_groups_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_groups
    ADD CONSTRAINT customer_groups_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: customer_histories customer_histories_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_histories
    ADD CONSTRAINT customer_histories_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: customer_histories customer_histories_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_histories
    ADD CONSTRAINT customer_histories_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: customer_types customer_types_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_types
    ADD CONSTRAINT customer_types_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: customer_value_cards customer_value_cards_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_value_cards
    ADD CONSTRAINT customer_value_cards_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: customer_value_cards customer_value_cards_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_value_cards
    ADD CONSTRAINT customer_value_cards_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: customer_value_cards customer_value_cards_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customer_value_cards
    ADD CONSTRAINT customer_value_cards_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: customers customers_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: customers customers_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: customers customers_customer_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_customer_type_id_foreign FOREIGN KEY (customer_type_id) REFERENCES public.customer_types(id);


--
-- Name: customers customers_route_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_route_id_foreign FOREIGN KEY (route_id) REFERENCES public.routes(id);


--
-- Name: customers customers_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: customers customers_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.customers
    ADD CONSTRAINT customers_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: damage_memo_details damage_memo_details_damage_memo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_details
    ADD CONSTRAINT damage_memo_details_damage_memo_id_foreign FOREIGN KEY (damage_memo_id) REFERENCES public.damage_memos(id) ON DELETE CASCADE;


--
-- Name: damage_memo_details damage_memo_details_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_details
    ADD CONSTRAINT damage_memo_details_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: damage_memo_details damage_memo_details_scanned_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_details
    ADD CONSTRAINT damage_memo_details_scanned_by_id_foreign FOREIGN KEY (scanned_by_id) REFERENCES public.users(id);


--
-- Name: damage_memo_items damage_memo_items_damage_memo_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_items
    ADD CONSTRAINT damage_memo_items_damage_memo_id_foreign FOREIGN KEY (damage_memo_id) REFERENCES public.damage_memos(id) ON DELETE CASCADE;


--
-- Name: damage_memo_items damage_memo_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_items
    ADD CONSTRAINT damage_memo_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: damage_memo_items damage_memo_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memo_items
    ADD CONSTRAINT damage_memo_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: damage_memos damage_memos_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: damage_memos damage_memos_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: damage_memos damage_memos_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: damage_memos damage_memos_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: damage_memos damage_memos_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: damage_memos damage_memos_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: damage_memos damage_memos_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.damage_memos
    ADD CONSTRAINT damage_memos_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: delivery_entries delivery_entries_vendor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_entries
    ADD CONSTRAINT delivery_entries_vendor_id_foreign FOREIGN KEY (vendor_id) REFERENCES public.vendors(id) ON DELETE SET NULL;


--
-- Name: delivery_infos delivery_infos_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_infos
    ADD CONSTRAINT delivery_infos_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.acc_companies(id) ON DELETE SET NULL;


--
-- Name: delivery_infos delivery_infos_delivery_entry_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_infos
    ADD CONSTRAINT delivery_infos_delivery_entry_id_foreign FOREIGN KEY (delivery_entry_id) REFERENCES public.delivery_entries(id) ON DELETE SET NULL;


--
-- Name: delivery_infos delivery_infos_vendor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.delivery_infos
    ADD CONSTRAINT delivery_infos_vendor_id_foreign FOREIGN KEY (vendor_id) REFERENCES public.vendors(id) ON DELETE SET NULL;


--
-- Name: departments departments_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.departments
    ADD CONSTRAINT departments_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: discounts discounts_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.discounts
    ADD CONSTRAINT discounts_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: dispatch_clearing_credit_notes dispatch_clearing_credit_notes_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_credit_notes
    ADD CONSTRAINT dispatch_clearing_credit_notes_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: dispatch_clearing_credit_notes dispatch_clearing_credit_notes_credit_note_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_credit_notes
    ADD CONSTRAINT dispatch_clearing_credit_notes_credit_note_id_foreign FOREIGN KEY (credit_note_id) REFERENCES public.credit_notes(id);


--
-- Name: dispatch_clearing_credit_notes dispatch_clearing_credit_notes_dispatch_clearing_item_id_foreig; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_credit_notes
    ADD CONSTRAINT dispatch_clearing_credit_notes_dispatch_clearing_item_id_foreig FOREIGN KEY (dispatch_clearing_item_id) REFERENCES public.dispatch_clearing_items(id) ON DELETE CASCADE;


--
-- Name: dispatch_clearing_items dispatch_clearing_items_dispatch_clearing_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearing_items
    ADD CONSTRAINT dispatch_clearing_items_dispatch_clearing_id_foreign FOREIGN KEY (dispatch_clearing_id) REFERENCES public.dispatch_clearings(id) ON DELETE CASCADE;


--
-- Name: dispatch_clearings dispatch_clearings_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearings
    ADD CONSTRAINT dispatch_clearings_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: dispatch_clearings dispatch_clearings_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearings
    ADD CONSTRAINT dispatch_clearings_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: dispatch_clearings dispatch_clearings_team_lead_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearings
    ADD CONSTRAINT dispatch_clearings_team_lead_id_foreign FOREIGN KEY (team_lead_id) REFERENCES public.team_leaders(id) ON DELETE SET NULL;


--
-- Name: dispatch_clearings dispatch_clearings_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispatch_clearings
    ADD CONSTRAINT dispatch_clearings_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: item_histories item_histories_created_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_histories
    ADD CONSTRAINT item_histories_created_by_id_foreign FOREIGN KEY (created_by_id) REFERENCES public.users(id);


--
-- Name: item_histories item_histories_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_histories
    ADD CONSTRAINT item_histories_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: item_histories item_histories_movement_type_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_histories
    ADD CONSTRAINT item_histories_movement_type_id_foreign FOREIGN KEY (movement_type_id) REFERENCES public.movement_types(id) ON DELETE SET NULL;


--
-- Name: item_histories item_histories_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.item_histories
    ADD CONSTRAINT item_histories_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: items items_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id);


--
-- Name: items items_classification_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_classification_id_foreign FOREIGN KEY (classification_id) REFERENCES public.classifications(id);


--
-- Name: items items_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: items items_department_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_department_id_foreign FOREIGN KEY (department_id) REFERENCES public.departments(id);


--
-- Name: items items_last_adjusted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_last_adjusted_by_id_foreign FOREIGN KEY (last_adjusted_by_id) REFERENCES public.users(id);


--
-- Name: items items_last_delivered_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_last_delivered_by_id_foreign FOREIGN KEY (last_delivered_by_id) REFERENCES public.users(id);


--
-- Name: items items_last_inventory_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_last_inventory_by_id_foreign FOREIGN KEY (last_inventory_by_id) REFERENCES public.users(id);


--
-- Name: items items_last_sold_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_last_sold_by_id_foreign FOREIGN KEY (last_sold_by_id) REFERENCES public.users(id);


--
-- Name: items items_sub_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_sub_category_id_foreign FOREIGN KEY (sub_category_id) REFERENCES public.sub_categories(id);


--
-- Name: items items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: items items_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: journal_lines journal_lines_journal_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journal_lines
    ADD CONSTRAINT journal_lines_journal_id_foreign FOREIGN KEY (journal_id) REFERENCES public.journals(id) ON DELETE SET NULL;


--
-- Name: journals journals_voucher_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.journals
    ADD CONSTRAINT journals_voucher_id_foreign FOREIGN KEY (voucher_id) REFERENCES public.vouchers(id) ON DELETE SET NULL;


--
-- Name: location_transfer_items location_transfer_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfer_items
    ADD CONSTRAINT location_transfer_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: location_transfer_items location_transfer_items_location_transfer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfer_items
    ADD CONSTRAINT location_transfer_items_location_transfer_id_foreign FOREIGN KEY (location_transfer_id) REFERENCES public.location_transfers(id) ON DELETE CASCADE;


--
-- Name: location_transfer_items location_transfer_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfer_items
    ADD CONSTRAINT location_transfer_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: location_transfers location_transfers_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfers
    ADD CONSTRAINT location_transfers_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: location_transfers location_transfers_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfers
    ADD CONSTRAINT location_transfers_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: location_transfers location_transfers_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfers
    ADD CONSTRAINT location_transfers_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: location_transfers location_transfers_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfers
    ADD CONSTRAINT location_transfers_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: location_transfers location_transfers_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.location_transfers
    ADD CONSTRAINT location_transfers_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: misc_stock_in_items misc_stock_in_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_in_items
    ADD CONSTRAINT misc_stock_in_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: misc_stock_in_items misc_stock_in_items_misc_stock_in_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_in_items
    ADD CONSTRAINT misc_stock_in_items_misc_stock_in_id_foreign FOREIGN KEY (misc_stock_in_id) REFERENCES public.misc_stock_ins(id) ON DELETE CASCADE;


--
-- Name: misc_stock_in_items misc_stock_in_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_in_items
    ADD CONSTRAINT misc_stock_in_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: misc_stock_ins misc_stock_ins_branch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id);


--
-- Name: misc_stock_ins misc_stock_ins_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: misc_stock_ins misc_stock_ins_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: misc_stock_ins misc_stock_ins_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: misc_stock_ins misc_stock_ins_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: misc_stock_ins misc_stock_ins_sent_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_sent_by_id_foreign FOREIGN KEY (sent_by_id) REFERENCES public.users(id);


--
-- Name: misc_stock_ins misc_stock_ins_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: misc_stock_ins misc_stock_ins_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_ins
    ADD CONSTRAINT misc_stock_ins_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: misc_stock_out_items misc_stock_out_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_out_items
    ADD CONSTRAINT misc_stock_out_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: misc_stock_out_items misc_stock_out_items_misc_stock_out_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_out_items
    ADD CONSTRAINT misc_stock_out_items_misc_stock_out_id_foreign FOREIGN KEY (misc_stock_out_id) REFERENCES public.misc_stock_outs(id) ON DELETE CASCADE;


--
-- Name: misc_stock_out_items misc_stock_out_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_out_items
    ADD CONSTRAINT misc_stock_out_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: misc_stock_outs misc_stock_outs_branch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id);


--
-- Name: misc_stock_outs misc_stock_outs_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: misc_stock_outs misc_stock_outs_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: misc_stock_outs misc_stock_outs_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: misc_stock_outs misc_stock_outs_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: misc_stock_outs misc_stock_outs_sent_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_sent_by_id_foreign FOREIGN KEY (sent_by_id) REFERENCES public.users(id);


--
-- Name: misc_stock_outs misc_stock_outs_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.misc_stock_outs
    ADD CONSTRAINT misc_stock_outs_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: order_slip_items order_slip_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slip_items
    ADD CONSTRAINT order_slip_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: order_slip_items order_slip_items_order_slip_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slip_items
    ADD CONSTRAINT order_slip_items_order_slip_id_foreign FOREIGN KEY (order_slip_id) REFERENCES public.order_slips(id) ON DELETE CASCADE;


--
-- Name: order_slip_items order_slip_items_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slip_items
    ADD CONSTRAINT order_slip_items_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: order_slip_items order_slip_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slip_items
    ADD CONSTRAINT order_slip_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: order_slips order_slips_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: order_slips order_slips_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: order_slips order_slips_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: order_slips order_slips_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: order_slips order_slips_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: order_slips order_slips_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: order_slips order_slips_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.order_slips
    ADD CONSTRAINT order_slips_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: payees payees_vendor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payees
    ADD CONSTRAINT payees_vendor_id_foreign FOREIGN KEY (vendor_id) REFERENCES public.vendors(id) ON DELETE SET NULL;


--
-- Name: payment_remittance_items payment_remittance_items_payment_remittance_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittance_items
    ADD CONSTRAINT payment_remittance_items_payment_remittance_id_foreign FOREIGN KEY (payment_remittance_id) REFERENCES public.payment_remittances(id) ON DELETE CASCADE;


--
-- Name: payment_remittances payment_remittances_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances
    ADD CONSTRAINT payment_remittances_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: payment_remittances payment_remittances_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances
    ADD CONSTRAINT payment_remittances_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: payment_remittances payment_remittances_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances
    ADD CONSTRAINT payment_remittances_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: payment_remittances payment_remittances_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances
    ADD CONSTRAINT payment_remittances_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: payment_remittances payment_remittances_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances
    ADD CONSTRAINT payment_remittances_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: payment_remittances payment_remittances_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.payment_remittances
    ADD CONSTRAINT payment_remittances_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: permission_role permission_role_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permission_role
    ADD CONSTRAINT permission_role_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON DELETE CASCADE;


--
-- Name: permission_role permission_role_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permission_role
    ADD CONSTRAINT permission_role_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE CASCADE;


--
-- Name: permission_user permission_user_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permission_user
    ADD CONSTRAINT permission_user_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON DELETE CASCADE;


--
-- Name: permission_user permission_user_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permission_user
    ADD CONSTRAINT permission_user_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;


--
-- Name: physical_inventories physical_inventories_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories
    ADD CONSTRAINT physical_inventories_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: physical_inventories physical_inventories_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories
    ADD CONSTRAINT physical_inventories_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: physical_inventories physical_inventories_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories
    ADD CONSTRAINT physical_inventories_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: physical_inventories physical_inventories_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories
    ADD CONSTRAINT physical_inventories_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: physical_inventories physical_inventories_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories
    ADD CONSTRAINT physical_inventories_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: physical_inventories physical_inventories_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventories
    ADD CONSTRAINT physical_inventories_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: physical_inventory_items physical_inventory_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventory_items
    ADD CONSTRAINT physical_inventory_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: physical_inventory_items physical_inventory_items_physical_inventory_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventory_items
    ADD CONSTRAINT physical_inventory_items_physical_inventory_id_foreign FOREIGN KEY (physical_inventory_id) REFERENCES public.physical_inventories(id) ON DELETE CASCADE;


--
-- Name: physical_inventory_items physical_inventory_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.physical_inventory_items
    ADD CONSTRAINT physical_inventory_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: picklist_lines picklist_lines_order_slip_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_lines
    ADD CONSTRAINT picklist_lines_order_slip_id_foreign FOREIGN KEY (order_slip_id) REFERENCES public.order_slips(id);


--
-- Name: picklist_lines picklist_lines_picklist_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_lines
    ADD CONSTRAINT picklist_lines_picklist_id_foreign FOREIGN KEY (picklist_id) REFERENCES public.picklists(id) ON DELETE CASCADE;


--
-- Name: picklist_lines picklist_lines_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_lines
    ADD CONSTRAINT picklist_lines_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: picklist_scan_items picklist_scan_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_scan_items
    ADD CONSTRAINT picklist_scan_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: picklist_scan_items picklist_scan_items_picklist_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_scan_items
    ADD CONSTRAINT picklist_scan_items_picklist_id_foreign FOREIGN KEY (picklist_id) REFERENCES public.picklists(id) ON DELETE CASCADE;


--
-- Name: picklist_scan_items picklist_scan_items_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklist_scan_items
    ADD CONSTRAINT picklist_scan_items_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: picklists picklists_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: picklists picklists_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: picklists picklists_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: picklists picklists_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: picklists picklists_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: picklists picklists_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: picklists picklists_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: picklists picklists_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: picklists picklists_team_lead_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_team_lead_id_foreign FOREIGN KEY (team_lead_id) REFERENCES public.team_leaders(id) ON DELETE SET NULL;


--
-- Name: picklists picklists_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.picklists
    ADD CONSTRAINT picklists_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: pickup_authorities pickup_authorities_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: pickup_authorities pickup_authorities_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: pickup_authorities pickup_authorities_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: pickup_authorities pickup_authorities_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: pickup_authorities pickup_authorities_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: pickup_authorities pickup_authorities_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: pickup_authorities pickup_authorities_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: pickup_authorities pickup_authorities_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: pickup_authorities pickup_authorities_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authorities
    ADD CONSTRAINT pickup_authorities_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: pickup_authority_items pickup_authority_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authority_items
    ADD CONSTRAINT pickup_authority_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: pickup_authority_items pickup_authority_items_pickup_authority_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authority_items
    ADD CONSTRAINT pickup_authority_items_pickup_authority_id_foreign FOREIGN KEY (pickup_authority_id) REFERENCES public.pickup_authorities(id) ON DELETE CASCADE;


--
-- Name: pickup_authority_items pickup_authority_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pickup_authority_items
    ADD CONSTRAINT pickup_authority_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: purchase_order_items purchase_order_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_order_items
    ADD CONSTRAINT purchase_order_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: purchase_order_items purchase_order_items_purchase_order_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_order_items
    ADD CONSTRAINT purchase_order_items_purchase_order_id_foreign FOREIGN KEY (purchase_order_id) REFERENCES public.purchase_orders(id) ON DELETE CASCADE;


--
-- Name: purchase_order_items purchase_order_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_order_items
    ADD CONSTRAINT purchase_order_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: purchase_orders purchase_orders_branch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id);


--
-- Name: purchase_orders purchase_orders_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: purchase_orders purchase_orders_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: purchase_orders purchase_orders_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: purchase_orders purchase_orders_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: purchase_orders purchase_orders_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: purchase_orders purchase_orders_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: purchase_orders purchase_orders_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.purchase_orders
    ADD CONSTRAINT purchase_orders_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: return_credit_notes return_credit_notes_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.return_credit_notes
    ADD CONSTRAINT return_credit_notes_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: return_credit_notes return_credit_notes_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.return_credit_notes
    ADD CONSTRAINT return_credit_notes_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: return_credit_notes return_credit_notes_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.return_credit_notes
    ADD CONSTRAINT return_credit_notes_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: return_credit_notes return_credit_notes_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.return_credit_notes
    ADD CONSTRAINT return_credit_notes_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: return_credit_notes return_credit_notes_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.return_credit_notes
    ADD CONSTRAINT return_credit_notes_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: rounding_rules rounding_rules_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rounding_rules
    ADD CONSTRAINT rounding_rules_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: rounding_rules rounding_rules_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rounding_rules
    ADD CONSTRAINT rounding_rules_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: routes routes_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.routes
    ADD CONSTRAINT routes_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_ar_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_ar_user_id_foreign FOREIGN KEY (ar_user_id) REFERENCES public.users(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: sales_invoice_archives sales_invoice_archives_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: sales_invoice_archives sales_invoice_archives_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: sales_invoice_archives sales_invoice_archives_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: sales_invoice_archives sales_invoice_archives_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_archives
    ADD CONSTRAINT sales_invoice_archives_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: sales_invoice_item_extensions sales_invoice_item_extensions_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_item_extensions
    ADD CONSTRAINT sales_invoice_item_extensions_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: sales_invoice_item_extensions sales_invoice_item_extensions_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_item_extensions
    ADD CONSTRAINT sales_invoice_item_extensions_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: sales_invoice_item_extensions sales_invoice_item_extensions_sales_invoice_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_item_extensions
    ADD CONSTRAINT sales_invoice_item_extensions_sales_invoice_item_id_foreign FOREIGN KEY (sales_invoice_item_id) REFERENCES public.sales_invoice_items(id);


--
-- Name: sales_invoice_item_extensions sales_invoice_item_extensions_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_item_extensions
    ADD CONSTRAINT sales_invoice_item_extensions_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: sales_invoice_items sales_invoice_items_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_items
    ADD CONSTRAINT sales_invoice_items_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: sales_invoice_items sales_invoice_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_items
    ADD CONSTRAINT sales_invoice_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: sales_invoice_items sales_invoice_items_sales_invoice_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_items
    ADD CONSTRAINT sales_invoice_items_sales_invoice_id_foreign FOREIGN KEY (sales_invoice_id) REFERENCES public.sales_invoices(id) ON DELETE CASCADE;


--
-- Name: sales_invoice_items sales_invoice_items_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_items
    ADD CONSTRAINT sales_invoice_items_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: sales_invoice_items sales_invoice_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoice_items
    ADD CONSTRAINT sales_invoice_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: sales_invoices sales_invoices_ar_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_ar_user_id_foreign FOREIGN KEY (ar_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: sales_invoices sales_invoices_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: sales_invoices sales_invoices_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: sales_invoices sales_invoices_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: sales_invoices sales_invoices_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: sales_invoices sales_invoices_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: sales_invoices sales_invoices_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: sales_invoices sales_invoices_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: sales_invoices sales_invoices_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sales_invoices
    ADD CONSTRAINT sales_invoices_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: salesman_groups salesman_groups_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_groups
    ADD CONSTRAINT salesman_groups_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: salesman_phones salesman_phones_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesman_phones
    ADD CONSTRAINT salesman_phones_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id) ON DELETE CASCADE;


--
-- Name: salesmen salesmen_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesmen
    ADD CONSTRAINT salesmen_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: salesmen salesmen_salesman_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.salesmen
    ADD CONSTRAINT salesmen_salesman_group_id_foreign FOREIGN KEY (salesman_group_id) REFERENCES public.salesman_groups(id);


--
-- Name: scan_invoice_outstandings scan_invoice_outstandings_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_outstandings
    ADD CONSTRAINT scan_invoice_outstandings_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: scan_invoice_outstandings scan_invoice_outstandings_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_outstandings
    ADD CONSTRAINT scan_invoice_outstandings_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: scan_invoice_outstandings scan_invoice_outstandings_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_outstandings
    ADD CONSTRAINT scan_invoice_outstandings_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: scan_invoice_outstandings scan_invoice_outstandings_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_outstandings
    ADD CONSTRAINT scan_invoice_outstandings_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: scan_invoice_pending_items scan_invoice_pending_items_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_pending_items
    ADD CONSTRAINT scan_invoice_pending_items_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: scan_invoice_return_items scan_invoice_return_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_return_items
    ADD CONSTRAINT scan_invoice_return_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: scan_invoice_return_items scan_invoice_return_items_scan_invoice_return_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_return_items
    ADD CONSTRAINT scan_invoice_return_items_scan_invoice_return_id_foreign FOREIGN KEY (scan_invoice_return_id) REFERENCES public.scan_invoice_returns(id) ON DELETE CASCADE;


--
-- Name: scan_invoice_return_items scan_invoice_return_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_return_items
    ADD CONSTRAINT scan_invoice_return_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: scan_invoice_returns scan_invoice_returns_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: scan_invoice_returns scan_invoice_returns_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: scan_invoice_returns scan_invoice_returns_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: scan_invoice_returns scan_invoice_returns_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: scan_invoice_returns scan_invoice_returns_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: scan_invoice_returns scan_invoice_returns_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: scan_invoice_returns scan_invoice_returns_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: scan_invoice_returns scan_invoice_returns_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: scan_invoice_returns scan_invoice_returns_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.scan_invoice_returns
    ADD CONSTRAINT scan_invoice_returns_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: servicing_order_lines servicing_order_lines_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_order_lines
    ADD CONSTRAINT servicing_order_lines_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: servicing_order_lines servicing_order_lines_servicing_order_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_order_lines
    ADD CONSTRAINT servicing_order_lines_servicing_order_id_foreign FOREIGN KEY (servicing_order_id) REFERENCES public.servicing_orders(id) ON DELETE CASCADE;


--
-- Name: servicing_order_lines servicing_order_lines_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_order_lines
    ADD CONSTRAINT servicing_order_lines_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: servicing_orders servicing_orders_cancelled_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_cancelled_by_foreign FOREIGN KEY (cancelled_by) REFERENCES public.users(id);


--
-- Name: servicing_orders servicing_orders_completed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_completed_by_foreign FOREIGN KEY (completed_by) REFERENCES public.users(id);


--
-- Name: servicing_orders servicing_orders_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: servicing_orders servicing_orders_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id);


--
-- Name: servicing_orders servicing_orders_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: servicing_orders servicing_orders_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: servicing_orders servicing_orders_posted_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_posted_by_foreign FOREIGN KEY (posted_by) REFERENCES public.users(id);


--
-- Name: servicing_orders servicing_orders_printed_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_printed_by_foreign FOREIGN KEY (printed_by) REFERENCES public.users(id);


--
-- Name: servicing_orders servicing_orders_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: servicing_orders servicing_orders_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.servicing_orders
    ADD CONSTRAINT servicing_orders_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: sms_bad_order_items sms_bad_order_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_bad_order_items
    ADD CONSTRAINT sms_bad_order_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: sms_bad_order_items sms_bad_order_items_sms_message_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_bad_order_items
    ADD CONSTRAINT sms_bad_order_items_sms_message_id_foreign FOREIGN KEY (sms_message_id) REFERENCES public.sms_messages(id) ON DELETE CASCADE;


--
-- Name: sms_messages sms_messages_customer_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_messages
    ADD CONSTRAINT sms_messages_customer_id_foreign FOREIGN KEY (customer_id) REFERENCES public.customers(id) ON DELETE SET NULL;


--
-- Name: sms_messages sms_messages_order_slip_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_messages
    ADD CONSTRAINT sms_messages_order_slip_id_foreign FOREIGN KEY (order_slip_id) REFERENCES public.order_slips(id) ON DELETE SET NULL;


--
-- Name: sms_messages sms_messages_resolved_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_messages
    ADD CONSTRAINT sms_messages_resolved_by_foreign FOREIGN KEY (resolved_by) REFERENCES public.users(id);


--
-- Name: sms_messages sms_messages_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sms_messages
    ADD CONSTRAINT sms_messages_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id) ON DELETE SET NULL;


--
-- Name: stock_adjustment_items stock_adjustment_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustment_items
    ADD CONSTRAINT stock_adjustment_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: stock_adjustment_items stock_adjustment_items_stock_adjustment_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustment_items
    ADD CONSTRAINT stock_adjustment_items_stock_adjustment_id_foreign FOREIGN KEY (stock_adjustment_id) REFERENCES public.stock_adjustments(id) ON DELETE CASCADE;


--
-- Name: stock_adjustments stock_adjustments_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustments
    ADD CONSTRAINT stock_adjustments_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: stock_adjustments stock_adjustments_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustments
    ADD CONSTRAINT stock_adjustments_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: stock_adjustments stock_adjustments_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustments
    ADD CONSTRAINT stock_adjustments_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: stock_adjustments stock_adjustments_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustments
    ADD CONSTRAINT stock_adjustments_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: stock_adjustments stock_adjustments_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_adjustments
    ADD CONSTRAINT stock_adjustments_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: stock_receiving_batches stock_receiving_batches_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_batches
    ADD CONSTRAINT stock_receiving_batches_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: stock_receiving_batches stock_receiving_batches_stock_receiving_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_batches
    ADD CONSTRAINT stock_receiving_batches_stock_receiving_id_foreign FOREIGN KEY (stock_receiving_id) REFERENCES public.stock_receivings(id) ON DELETE CASCADE;


--
-- Name: stock_receiving_items stock_receiving_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_items
    ADD CONSTRAINT stock_receiving_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: stock_receiving_items stock_receiving_items_stock_receiving_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_items
    ADD CONSTRAINT stock_receiving_items_stock_receiving_id_foreign FOREIGN KEY (stock_receiving_id) REFERENCES public.stock_receivings(id) ON DELETE CASCADE;


--
-- Name: stock_receiving_items stock_receiving_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receiving_items
    ADD CONSTRAINT stock_receiving_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: stock_receivings stock_receivings_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receivings
    ADD CONSTRAINT stock_receivings_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: stock_receivings stock_receivings_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receivings
    ADD CONSTRAINT stock_receivings_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: stock_receivings stock_receivings_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receivings
    ADD CONSTRAINT stock_receivings_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: stock_receivings stock_receivings_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receivings
    ADD CONSTRAINT stock_receivings_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: stock_receivings stock_receivings_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.stock_receivings
    ADD CONSTRAINT stock_receivings_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: sub_categories sub_categories_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sub_categories
    ADD CONSTRAINT sub_categories_category_id_foreign FOREIGN KEY (category_id) REFERENCES public.categories(id);


--
-- Name: sub_categories sub_categories_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sub_categories
    ADD CONSTRAINT sub_categories_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: supplier_histories supplier_histories_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_histories
    ADD CONSTRAINT supplier_histories_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: supplier_histories supplier_histories_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.supplier_histories
    ADD CONSTRAINT supplier_histories_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: suppliers suppliers_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.suppliers
    ADD CONSTRAINT suppliers_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: transfer_in_items transfer_in_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_in_items
    ADD CONSTRAINT transfer_in_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: transfer_in_items transfer_in_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_in_items
    ADD CONSTRAINT transfer_in_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: transfer_in_items transfer_in_items_transfer_in_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_in_items
    ADD CONSTRAINT transfer_in_items_transfer_in_id_foreign FOREIGN KEY (transfer_in_id) REFERENCES public.transfer_ins(id) ON DELETE CASCADE;


--
-- Name: transfer_ins transfer_ins_branch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id);


--
-- Name: transfer_ins transfer_ins_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: transfer_ins transfer_ins_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: transfer_ins transfer_ins_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: transfer_ins transfer_ins_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: transfer_ins transfer_ins_sent_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_sent_by_id_foreign FOREIGN KEY (sent_by_id) REFERENCES public.users(id);


--
-- Name: transfer_ins transfer_ins_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: transfer_ins transfer_ins_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_ins
    ADD CONSTRAINT transfer_ins_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: transfer_out_items transfer_out_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_out_items
    ADD CONSTRAINT transfer_out_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: transfer_out_items transfer_out_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_out_items
    ADD CONSTRAINT transfer_out_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: transfer_out_items transfer_out_items_transfer_out_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_out_items
    ADD CONSTRAINT transfer_out_items_transfer_out_id_foreign FOREIGN KEY (transfer_out_id) REFERENCES public.transfer_outs(id) ON DELETE CASCADE;


--
-- Name: transfer_outs transfer_outs_branch_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_branch_id_foreign FOREIGN KEY (branch_id) REFERENCES public.branches(id);


--
-- Name: transfer_outs transfer_outs_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: transfer_outs transfer_outs_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: transfer_outs transfer_outs_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: transfer_outs transfer_outs_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: transfer_outs transfer_outs_sent_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_sent_by_id_foreign FOREIGN KEY (sent_by_id) REFERENCES public.users(id);


--
-- Name: transfer_outs transfer_outs_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: transfer_outs transfer_outs_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.transfer_outs
    ADD CONSTRAINT transfer_outs_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: units_of_measure units_of_measure_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.units_of_measure
    ADD CONSTRAINT units_of_measure_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: users users_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: users users_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON DELETE SET NULL;


--
-- Name: value_point_items value_point_items_value_point_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_point_items
    ADD CONSTRAINT value_point_items_value_point_id_foreign FOREIGN KEY (value_point_id) REFERENCES public.value_points(id) ON DELETE CASCADE;


--
-- Name: value_points value_points_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_points
    ADD CONSTRAINT value_points_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: value_points value_points_customer_value_card_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_points
    ADD CONSTRAINT value_points_customer_value_card_id_foreign FOREIGN KEY (customer_value_card_id) REFERENCES public.customer_value_cards(id);


--
-- Name: value_points value_points_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_points
    ADD CONSTRAINT value_points_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id);


--
-- Name: value_points value_points_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.value_points
    ADD CONSTRAINT value_points_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: van_loading_lines van_loading_lines_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_lines
    ADD CONSTRAINT van_loading_lines_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: van_loading_lines van_loading_lines_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_lines
    ADD CONSTRAINT van_loading_lines_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: van_loading_lines van_loading_lines_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_lines
    ADD CONSTRAINT van_loading_lines_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: van_loading_lines van_loading_lines_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_lines
    ADD CONSTRAINT van_loading_lines_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: van_loading_lines van_loading_lines_van_loading_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_lines
    ADD CONSTRAINT van_loading_lines_van_loading_id_foreign FOREIGN KEY (van_loading_id) REFERENCES public.van_loadings(id) ON DELETE CASCADE;


--
-- Name: van_loading_returns van_loading_returns_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_returns
    ADD CONSTRAINT van_loading_returns_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: van_loading_returns van_loading_returns_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_returns
    ADD CONSTRAINT van_loading_returns_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: van_loading_returns van_loading_returns_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_returns
    ADD CONSTRAINT van_loading_returns_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: van_loading_returns van_loading_returns_van_loading_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loading_returns
    ADD CONSTRAINT van_loading_returns_van_loading_id_foreign FOREIGN KEY (van_loading_id) REFERENCES public.van_loadings(id) ON DELETE CASCADE;


--
-- Name: van_loadings van_loadings_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: van_loadings van_loadings_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: van_loadings van_loadings_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: van_loadings van_loadings_posted_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_posted_by_id_foreign FOREIGN KEY (posted_by_id) REFERENCES public.users(id);


--
-- Name: van_loadings van_loadings_printed_by_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_printed_by_id_foreign FOREIGN KEY (printed_by_id) REFERENCES public.users(id);


--
-- Name: van_loadings van_loadings_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: van_loadings van_loadings_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.van_loadings
    ADD CONSTRAINT van_loadings_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: vehicles vehicles_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicles
    ADD CONSTRAINT vehicles_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: vehicles vehicles_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehicles
    ADD CONSTRAINT vehicles_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: vendor_invoices vendor_invoices_company_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_invoices
    ADD CONSTRAINT vendor_invoices_company_id_foreign FOREIGN KEY (company_id) REFERENCES public.acc_companies(id) ON DELETE SET NULL;


--
-- Name: vendor_invoices vendor_invoices_vendor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_invoices
    ADD CONSTRAINT vendor_invoices_vendor_id_foreign FOREIGN KEY (vendor_id) REFERENCES public.vendors(id) ON DELETE SET NULL;


--
-- Name: vendor_invoices vendor_invoices_voucher_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendor_invoices
    ADD CONSTRAINT vendor_invoices_voucher_id_foreign FOREIGN KEY (voucher_id) REFERENCES public.vouchers(id) ON DELETE SET NULL;


--
-- Name: vendors vendors_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vendors
    ADD CONSTRAINT vendors_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id) ON DELETE SET NULL;


--
-- Name: voucher_accounts voucher_accounts_voucher_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_accounts
    ADD CONSTRAINT voucher_accounts_voucher_id_foreign FOREIGN KEY (voucher_id) REFERENCES public.vouchers(id) ON DELETE CASCADE;


--
-- Name: voucher_adjustments voucher_adjustments_nature_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_adjustments
    ADD CONSTRAINT voucher_adjustments_nature_id_foreign FOREIGN KEY (nature_id) REFERENCES public.deduction_natures(id) ON DELETE SET NULL;


--
-- Name: voucher_adjustments voucher_adjustments_voucher_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_adjustments
    ADD CONSTRAINT voucher_adjustments_voucher_id_foreign FOREIGN KEY (voucher_id) REFERENCES public.vouchers(id) ON DELETE CASCADE;


--
-- Name: voucher_deductions voucher_deductions_nature_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_deductions
    ADD CONSTRAINT voucher_deductions_nature_id_foreign FOREIGN KEY (nature_id) REFERENCES public.deduction_natures(id) ON DELETE SET NULL;


--
-- Name: voucher_deductions voucher_deductions_voucher_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.voucher_deductions
    ADD CONSTRAINT voucher_deductions_voucher_id_foreign FOREIGN KEY (voucher_id) REFERENCES public.vouchers(id) ON DELETE CASCADE;


--
-- Name: vouchers vouchers_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vouchers
    ADD CONSTRAINT vouchers_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: vouchers vouchers_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vouchers
    ADD CONSTRAINT vouchers_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: vouchers vouchers_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vouchers
    ADD CONSTRAINT vouchers_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: vouchers vouchers_vendor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vouchers
    ADD CONSTRAINT vouchers_vendor_id_foreign FOREIGN KEY (vendor_id) REFERENCES public.vendors(id) ON DELETE SET NULL;


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_customer_group_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_customer_group_id_foreign FOREIGN KEY (customer_group_id) REFERENCES public.customer_groups(id);


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id) ON DELETE SET NULL;


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_pay_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_pay_status_id_foreign FOREIGN KEY (pay_status_id) REFERENCES public.pay_statuses(id) ON DELETE SET NULL;


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- Name: warehouse_manifest_documents warehouse_manifest_documents_warehouse_manifest_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_documents
    ADD CONSTRAINT warehouse_manifest_documents_warehouse_manifest_id_foreign FOREIGN KEY (warehouse_manifest_id) REFERENCES public.warehouse_manifests(id) ON DELETE CASCADE;


--
-- Name: warehouse_manifest_line_items warehouse_manifest_line_items_discount_tag_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_line_items
    ADD CONSTRAINT warehouse_manifest_line_items_discount_tag_id_foreign FOREIGN KEY (discount_tag_id) REFERENCES public.discount_tags(id) ON DELETE SET NULL;


--
-- Name: warehouse_manifest_line_items warehouse_manifest_line_items_item_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_line_items
    ADD CONSTRAINT warehouse_manifest_line_items_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id);


--
-- Name: warehouse_manifest_line_items warehouse_manifest_line_items_salesman_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_line_items
    ADD CONSTRAINT warehouse_manifest_line_items_salesman_id_foreign FOREIGN KEY (salesman_id) REFERENCES public.salesmen(id);


--
-- Name: warehouse_manifest_line_items warehouse_manifest_line_items_supplier_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifest_line_items
    ADD CONSTRAINT warehouse_manifest_line_items_supplier_id_foreign FOREIGN KEY (supplier_id) REFERENCES public.suppliers(id);


--
-- Name: warehouse_manifests warehouse_manifests_created_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifests
    ADD CONSTRAINT warehouse_manifests_created_by_foreign FOREIGN KEY (created_by) REFERENCES public.users(id);


--
-- Name: warehouse_manifests warehouse_manifests_doc_status_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifests
    ADD CONSTRAINT warehouse_manifests_doc_status_id_foreign FOREIGN KEY (doc_status_id) REFERENCES public.doc_statuses(id);


--
-- Name: warehouse_manifests warehouse_manifests_team_lead_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifests
    ADD CONSTRAINT warehouse_manifests_team_lead_id_foreign FOREIGN KEY (team_lead_id) REFERENCES public.team_leaders(id) ON DELETE SET NULL;


--
-- Name: warehouse_manifests warehouse_manifests_updated_by_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.warehouse_manifests
    ADD CONSTRAINT warehouse_manifests_updated_by_foreign FOREIGN KEY (updated_by) REFERENCES public.users(id);


--
-- PostgreSQL database dump complete
--
