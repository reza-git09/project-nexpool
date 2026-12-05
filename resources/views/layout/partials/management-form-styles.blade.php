        .form-card {
            width: 100%;
            max-width: 900px;
            padding: 24px;
            border: 1px solid #e8ecf3;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .04);
        }

        .form-card--sectioned {
            overflow: hidden;
            padding: 0;
        }

        .form-card-header,
        .form-card--sectioned .form-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 18px;
            margin-bottom: 22px;
            border-bottom: 1px solid #eef2f7;
        }

        .form-card--sectioned .form-header {
            display: block;
            padding: 20px 24px;
            margin: 0;
            background: #fcfdff;
        }

        .form-card-header h3,
        .form-header h3 {
            color: #172033;
            font-size: 15px;
        }

        .form-card-header p,
        .form-header p {
            margin-top: 4px;
            color: #64748b;
            font-size: 12px;
            line-height: 1.5;
        }

        .form-card-icon {
            display: flex;
            flex: 0 0 36px;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #eff6ff;
            color: #2563eb;
        }

        .form-card--sectioned .form-body {
            padding: 24px;
        }

        .form-card .form-group {
            margin-bottom: 18px;
        }

        .form-card .form-group input:not([type="file"]),
        .form-card .form-group select,
        .form-card .form-group textarea,
        .form-card .form-control:not([type="file"]) {
            min-height: 44px;
            border: 1px solid #d8e0eb;
            border-radius: 9px;
            color: #172033;
            font-size: 13px;
        }

        .form-card .form-group input[type="file"],
        .form-card .form-control[type="file"] {
            min-height: auto;
        }

        .form-card .form-group textarea {
            min-height: 110px;
            line-height: 1.5;
        }

        .form-card .form-group input:not([type="file"]):focus,
        .form-card .form-group select:focus,
        .form-card .form-group textarea:focus,
        .form-card .form-control:not([type="file"]):focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
        }

        .form-grid,
        .form-row {
            grid-template-columns: minmax(0, 1fr);
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .buttons,
        .button-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #eef2f7;
        }

        .divider + .button-group {
            margin-top: 0;
            padding-top: 0;
            border-top: 0;
        }

        .form-card .btn {
            min-height: 42px;
            padding: 10px 16px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 700;
        }

        .form-card .btn-primary {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
        }

        .form-card .btn-secondary {
            border: 1px solid #e2e8f0;
            background: #f1f5f9;
            color: #475569;
        }

        @media (max-width: 600px) {
            .form-card,
            .form-card--sectioned .form-body {
                padding: 18px;
            }

            .form-card--sectioned .form-header {
                padding: 18px;
            }

            .buttons,
            .button-group {
                flex-direction: column;
            }

            .form-card .btn {
                width: 100%;
            }
        }
