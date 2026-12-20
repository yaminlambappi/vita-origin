<fieldset class="border rounded p-4 mb-3" data-row>
    <legend class="fs-6">{{ $label }}</legend>
    @if ($group === 'tiers' && !empty($row['id']))<input type="hidden" name="tiers[{{ $index }}][id]" value="{{ $row['id'] }}">@endif
    <div class="row">
    @foreach ($fields as $key => $caption)
        <label class="col-md-6 mb-3">{{ $caption }}
            @if ($key === 'from')
                <input class="form-check-input" type="checkbox" name="{{ $group }}[{{ $index }}][from]" value="1" @checked($row['from'] ?? false)>
            @else
                <input class="form-control" name="{{ $group }}[{{ $index }}][{{ $key }}]" value="{{ $row[$key] ?? '' }}"
                    type="{{ in_array($key, ['price','monthly']) ? 'number' : 'text' }}" @if(in_array($key, ['price','monthly'])) min="0" @endif @required(!in_array($key, ['monthly','format','timeframe','monthly_details']))>
            @endif
        </label>
    @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-light" data-remove>Remove {{ strtolower($label) }}</button>
</fieldset>
