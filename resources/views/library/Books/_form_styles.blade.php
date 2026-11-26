<style>
    .sm-book-page {
        width: 100%;
        min-width: 0;
    }

    .sm-book-page .sm-wrap {
        width: 100%;
        max-width: 1440px;
        min-width: 0;
        margin: 0 auto;
    }

    .sm-book-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        margin-bottom: 24px;
    }

    .sm-book-heading h1 {
        margin: 0;
        color: #172b3a;
        font-size: 24px;
        font-weight: 700;
        line-height: 1.3;
    }

    .sm-book-heading p {
        margin: 6px 0 0;
        color: #64748b;
        font-size: 14px;
        line-height: 1.5;
    }

    .sm-book-cancel {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 40px;
        padding: 9px 15px;
        border: 1px solid #dbe3eb;
        border-radius: 7px;
        background: #fff;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: background .2s ease, border-color .2s ease;
    }

    .sm-book-cancel:hover {
        background: #f8fafc;
        border-color: #b8c6d5;
    }

    .sm-book-form-alert {
        margin-bottom: 20px;
        padding: 14px 16px;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fef2f2;
        color: #991b1b;
        font-size: 13px;
    }

    .sm-book-form-alert strong {
        display: block;
        margin-bottom: 6px;
        font-weight: 700;
    }

    .sm-book-form-alert ul {
        margin: 0;
        padding-left: 20px;
    }

    .sm-book-form-alert li {
        margin-top: 3px;
    }

    .sm-book-form-panel {
        width: 100%;
        overflow: hidden;
    }

    .sm-book-form-panel .sm-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .sm-book-form-panel .sm-panel-head h2 {
        margin: 0;
        color: #172b3a;
        font-size: 16px;
        font-weight: 700;
    }

    .sm-book-form-panel .sm-panel-head p {
        margin: 5px 0 0;
        color: #64748b;
        font-size: 13px;
        line-height: 1.5;
    }

    .sm-book-reference {
        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border: 1px solid #dbe5ee;
        border-radius: 6px;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .sm-book-form-panel .sm-panel-body {
        padding: 22px;
    }

    .sm-book-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .sm-book-field {
        min-width: 0;
    }

    .sm-book-field-full {
        grid-column: 1 / -1;
    }

    .sm-book-field > label {
        display: block;
        margin-bottom: 7px;
        color: #475569;
        font-size: 13px;
        font-weight: 600;
    }

    .sm-book-field > label span {
        color: #dc2626;
    }

    .sm-book-field input:not([type="checkbox"]):not([type="file"]),
    .sm-book-field select,
    .sm-book-field textarea {
        display: block;
        width: 100%;
        min-height: 41px;
        padding: 9px 12px;
        border: 1px solid #dbe3eb;
        border-radius: 6px;
        background: #fff;
        color: #334155;
        font-family: inherit;
        font-size: 13px;
        outline: none;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .sm-book-field textarea {
        min-height: 105px;
        resize: vertical;
        line-height: 1.6;
    }

    .sm-book-field input:focus,
    .sm-book-field select:focus,
    .sm-book-field textarea:focus {
        border-color: #043f77;
        box-shadow: 0 0 0 2px rgba(4, 63, 119, .08);
    }

    .sm-book-field input::placeholder,
    .sm-book-field textarea::placeholder {
        color: #a0aab7;
    }

    .sm-book-field-error {
        display: block;
        margin-top: 5px;
        color: #dc2626;
        font-size: 12px;
    }

    .sm-book-field-hint {
        display: block;
        margin-top: 6px;
        color: #94a3b8;
        font-size: 11px;
    }

    .sm-book-upload-area {
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 15px;
        border: 1px dashed #cbd5e1;
        border-radius: 7px;
        background: #fafcff;
    }

    .sm-book-current-cover {
        display: flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 75px;
        width: 75px;
        height: 95px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 5px;
        background: #f1f5f9;
        color: #94a3b8;
        font-size: 10px;
        text-align: center;
    }

    .sm-book-current-cover img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .sm-book-upload-details {
        flex: 1;
        min-width: 0;
    }

    .sm-book-upload-details input[type="file"] {
        width: 100%;
        color: #475569;
        font-size: 12px;
    }

    .sm-book-upload-details small {
        display: block;
        margin-top: 8px;
        color: #94a3b8;
        font-size: 11px;
        line-height: 1.6;
    }

    .sm-book-active-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        padding: 15px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        background: #f8fafc;
    }

    .sm-book-active-box strong {
        display: block;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
    }

    .sm-book-active-box small {
        display: block;
        margin-top: 4px;
        color: #94a3b8;
        font-size: 11px;
    }

    .sm-book-switch {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        cursor: pointer;
    }

    .sm-book-switch input {
        width: 16px;
        height: 16px;
        accent-color: #043f77;
        cursor: pointer;
    }

    .sm-book-form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #edf1f5;
    }

    .sm-book-form-cancel,
    .sm-book-form-submit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 105px;
        min-height: 40px;
        padding: 9px 16px;
        border-radius: 6px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: background .2s ease;
    }

    .sm-book-form-cancel {
        border: 1px solid #dbe3eb;
        background: #fff;
        color: #475569;
    }

    .sm-book-form-cancel:hover {
        background: #f8fafc;
    }

    .sm-book-form-submit {
        border: 1px solid #043f77;
        background: #043f77;
        color: #fff;
    }

    .sm-book-form-submit:hover {
        background: #032f59;
    }

    @media (max-width: 640px) {
        .sm-book-heading {
            align-items: flex-start;
            flex-direction: column;
        }

        .sm-book-heading h1 {
            font-size: 21px;
        }

        .sm-book-cancel {
            width: 100%;
        }

        .sm-book-form-panel .sm-panel-head {
            align-items: flex-start;
            flex-direction: column;
        }

        .sm-book-form-panel .sm-panel-body {
            padding: 16px;
        }

        .sm-book-form-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .sm-book-field-full {
            grid-column: auto;
        }

        .sm-book-upload-area {
            align-items: flex-start;
            flex-direction: column;
        }

        .sm-book-active-box {
            align-items: flex-start;
            flex-direction: column;
        }

        .sm-book-form-actions {
            flex-direction: column-reverse;
        }

        .sm-book-form-cancel,
        .sm-book-form-submit {
            width: 100%;
        }
    }
</style>
