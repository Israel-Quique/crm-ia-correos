<form class="reports-filters" method="GET" action="{{ route('reports.stagnation') }}">
    <label>Sin nuevo evento durante
        <select name="stale_days">
            @foreach ([1, 3, 7, 14, 30] as $days)
                <option value="{{ $days }}" @selected($staleDays === $days)>{{ $days }} días</option>
            @endforeach
        </select>
    </label>
    <button type="submit">Aplicar umbral</button>
</form>
