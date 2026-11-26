<style>
    .sm-copy-form {
        display: grid;
        gap: 20px;
    }

    .sm-copy-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 17px;
    }

    .sm-copy-field {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
    }

    .sm-copy-field.full {
        grid-column: 1 / -1;
    }

    .sm-copy-field label {
        color: #263746;
        font-size: 13px;
        font-weight: 650;
    }

    .sm-copy-field label span {
        color: #dc3545;
    }

    .sm-copy-field input,
    .sm-copy-field select,
    .sm-copy-field textarea {
        width: 100%;
        min-height: 42px;
        padding: 9px 12px;
        border: 1px solid #d6dee7;
        border-radius: 7px;
        background: #fff;
        color: #263746;
        font-size: 13px;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }

    .sm-copy-field textarea {
        min-height: 100px;
        resize: vertical;
    }

    .sm-copy-field input:focus,
    .sm-copy-field select:focus,
    .sm-copy-field textarea:focus {
        border-color: #043f77;
        box-shadow: 0 0 0 3px rgba(4, 63, 119, .09);
    }

    .sm-copy-field .field-error {
        color: #dc3545;
        font-size: 12px;
    }

    .sm-copy-help {
        color: #758294;
        font-size: 11px;
    }

    .sm-copy-form-actions {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        padding-top: 17px;
        border-top: 1px solid #e9edf2;
    }

    .sm-copy-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 7px;
        min-height: 39px;
        padding: 9px 16px;
        border: 1px solid transparent;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: .2s;
    }

    .sm-copy-btn-primary {
        color: #fff;
        background: #043f77;
    }

    .sm-copy-btn-primary:hover {
        color: #fff;
        background: #032f5a;
    }

    .sm-copy-btn-light {
        color: #405166;
        background: #fff;
        border-color: #d6dee7;
    }

    .sm-copy-btn-light:hover {
        background: #f5f7fa;
        color: #263746;
    }

    @media (max-width: 650px) {
        .sm-copy-grid {
            grid-template-columns: 1fr;
        }

        .sm-copy-field.full {
            grid-column: auto;
        }

        .sm-copy-form-actions {
            flex-direction: column-reverse;
            align-items: stretch;
        }

        .sm-copy-form-actions .sm-copy-btn {
            width: 100%;
        }
    }
</style>