<form class="reports-filters" method="GET" action="{{ $filterRoute }}">
    <label>Desde
        <input type="date" name="from" value="{{ $from->toDateString() }}" required>
    </label>
    <label>Hasta
        <input type="date" name="to" value="{{ $to->toDateString() }}" required>
    </label>
    <button type="submit">Aplicar periodo</button>
</form>
