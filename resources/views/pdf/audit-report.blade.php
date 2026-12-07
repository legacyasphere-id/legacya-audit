<!DOCTYPE html>
<html lang="{{ $audit->locale }}">
<head>
    <meta charset="utf-8">
    <title>Legacya AI &amp; Web Audit - {{ $audit->brand_name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #181818; font-size: 11px; line-height: 1.45; margin: 24px; }
        .header { border-bottom: 2px solid #2F4F7F; padding-bottom: 12px; margin-bottom: 18px; }
        .eyebrow { font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; color: #2F4F7F; font-weight: bold; }
        h1 { font-size: 20px; margin: 4px 0 4px 0; }
        h2 { font-size: 13px; margin: 16px 0 8px 0; border-bottom: 1px solid #D9CFBF; padding-bottom: 4px; color: #2F4F7F; }
        .meta { color: #57534E; font-size: 10px; }
        .scores { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .scores td { border: 1px solid #D9CFBF; padding: 8px 10px; background: #FAF7F2; width: 20%; text-align: center; }
        .score-num { font-size: 18px; font-weight: bold; color: #181818; display: block; }
        .score-lbl { font-size: 9px; text-transform: uppercase; color: #57534E; }
        .summary-box { background: #FAF7F2; border: 1px solid #D9CFBF; padding: 10px 12px; margin-bottom: 14px; }
        .gap { border: 1px solid #E5DDD0; padding: 8px 10px; margin-bottom: 8px; }
        .gap-title { font-weight: bold; font-size: 11.5px; color: #181818; }
        .checks { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .checks th, .checks td { border: 1px solid #E5DDD0; padding: 6px 8px; text-align: left; vertical-align: top; }
        .checks th { background: #FAF7F2; font-size: 9.5px; text-transform: uppercase; }
        .sev-pass { color: #166534; font-weight: bold; }
        .sev-warn { color: #9A3412; font-weight: bold; }
        .sev-fail { color: #991B1B; font-weight: bold; }
        .footer { margin-top: 20px; border-top: 1px solid #D9CFBF; padding-top: 10px; font-size: 9.5px; color: #57534E; }
    </style>
</head>
<body>
    <div class="header">
        <div class="eyebrow">Legacya Sphere | AI &amp; Web Visibility Audit</div>
        <h1>{{ $audit->brand_name }} ({{ $audit->normalized_host }})</h1>
        <div class="meta">
            URL: {{ $audit->resolved_url ?? $audit->input_url }} |
            Category: {{ strtoupper($audit->category) }} |
            Completed: {{ $audit->completed_at?->format('Y-m-d H:i') }} UTC
        </div>
    </div>

    <table class="scores">
        <tr>
            <td><span class="score-num">{{ $audit->overall_score }}/100</span><span class="score-lbl">Overall</span></td>
            <td><span class="score-num">{{ $audit->mobile_perf_score }}/100</span><span class="score-lbl">Mobile &amp; CWV</span></td>
            <td><span class="score-num">{{ $audit->seo_score }}/100</span><span class="score-lbl">Technical SEO</span></td>
            <td><span class="score-num">{{ $audit->geo_ai_score }}/100</span><span class="score-lbl">AI / GEO</span></td>
            <td><span class="score-num">{{ $audit->conversion_score }}/100</span><span class="score-lbl">Conversion</span></td>
        </tr>
    </table>

    <div class="summary-box">
        <strong>Executive Summary:</strong>
        {{ $report['executive_summary'] ?? '' }}
    </div>

    <h2>Top 3 Priority Gaps</h2>
    @foreach(($report['priority_gaps'] ?? []) as $idx => $gap)
        <div class="gap">
            <div class="gap-title">{{ $idx + 1 }}. {{ $gap['title'] ?? '' }}</div>
            <div><strong>Impact:</strong> {{ $gap['impact'] ?? '' }}</div>
            <div><strong>Sprint Fix:</strong> {{ $gap['sprint_fix'] ?? '' }}</div>
        </div>
    @endforeach

    <h2>Full Diagnostic Checklist (14 Checks)</h2>
    <table class="checks">
        <thead>
            <tr>
                <th style="width: 12%;">Status</th>
                <th style="width: 26%;">Check</th>
                <th style="width: 26%;">Evidence</th>
                <th style="width: 36%;">Actionable Fix</th>
            </tr>
        </thead>
        <tbody>
            @foreach(($report['checks'] ?? []) as $check)
                <tr>
                    <td class="sev-{{ $check['severity'] ?? 'warn' }}">{{ strtoupper($check['severity'] ?? 'WARN') }} ({{ $check['earned_points'] ?? 0 }}/{{ $check['weight'] ?? 0 }})</td>
                    <td>{{ $check['label'] ?? '' }}</td>
                    <td>{{ $check['evidence_snippet'] ?? '-' }}</td>
                    <td>{{ $check['fix_recommendation'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Prepared by {{ $studio['name'] ?? 'Legacya Sphere' }} | WhatsApp: +{{ $studio['whatsapp'] ?? '' }} | Email: {{ $studio['email'] ?? '' }} | {{ $studio['portfolio_url'] ?? '' }}
    </div>
</body>
</html>
