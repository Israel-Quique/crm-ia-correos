<table class="metrics">
    <tr>
        @foreach ($metrics as $metric)
            <td>
                <span class="metric-label">{{ $metric['label'] }}</span>
                <span class="metric-value">{{ $metric['value'] }}</span>
            </td>
        @endforeach
    </tr>
</table>
