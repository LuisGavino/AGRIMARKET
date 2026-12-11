{{--
    Chart drawn by public/js/seller-reports.js from the JSON below, plus a data table for
    screen readers, printing and anyone without JavaScript.
    $id, $data (labels + series), $series (comma list shown first), $kind (line|area|bar), $label, $empty
--}}
<div class="chart-box" id="{{ $id }}" data-chart data-source="{{ $id }}-data" data-series="{{ $series }}" data-kind="{{ $kind }}">
    <div class="chart-box__legend" data-chart-legend></div>
    <div class="chart-box__plot" data-chart-plot role="img" aria-label="{{ $label }}"></div>
    <div class="chart-box__tip" data-chart-tip hidden></div>
    <p class="chart-box__empty" data-chart-empty hidden><x-icon name="inbox" :size="22" /> {{ $empty }}</p>
</div>
<script type="application/json" id="{{ $id }}-data">@json($data)</script>

<details class="chart-table">
    <summary>Show as table</summary>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Period</th>
                    @foreach ($data['series'] as $s)<th class="num">{{ $s['label'] }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($data['labels'] as $i => $bucket)
                    <tr>
                        <td>{{ $bucket }}</td>
                        @foreach ($data['series'] as $s)
                            @php $v = $s['values'][$i]; @endphp
                            <td class="num">{{ $v === null ? '—' : ($s['format'] === 'money' ? \App\Support\Format::money($v) : number_format($v)) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>
