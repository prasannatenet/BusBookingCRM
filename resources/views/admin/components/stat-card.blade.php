<article class="stat-card">
    <div class="stat-card-top">
        <span class="stat-card-icon {{ $stat['tone'] }}">
            <i class="bi {{ $stat['icon'] }}" aria-hidden="true"></i>
        </span>
        <span class="stat-card-period">All time</span>
    </div>
    <div class="stat-card-value">{{ number_format($stat['value']) }}</div>
    <h2>{{ $stat['label'] }}</h2>
    <p class="stat-card-availability {{ $stat['available'] ? 'is-available' : '' }}">
        <i class="bi {{ $stat['available'] ? 'bi-check-circle' : 'bi-dash-circle' }}" aria-hidden="true"></i>
        {{ $stat['available'] ? 'Live database data' : 'Module not implemented' }}
    </p>
</article>
