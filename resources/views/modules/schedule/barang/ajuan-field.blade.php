<label class="{{ $class ?? '' }}">
    <span data-sb-edit-text="{{ $field }}">{{ $copy[$field][$copyIndex] }}</span>
    @if ($manual ?? false)<span class="sb-manual-mark" aria-hidden="true">*</span>@endif
    @if (isset($choices[$field]))
        <select name="{{ $field }}" @required($required ?? false)>
            <option value="" data-sb-edit-text="pick">{{ $copy['pick'][$copyIndex] }}</option>
            @foreach ($choices[$field] as $value => $key)
                @if ($key !== null)
                    <option value="{{ $value }}" data-sb-edit-text="{{ $key }}">{{ $copy[$key][$copyIndex] }}</option>
                @else
                    <option value="{{ $value }}">{{ $value }}</option>
                @endif
            @endforeach
        </select>
    @elseif (($type ?? 'text') === 'textarea')
        <textarea name="{{ $field }}" rows="6" @readonly($readOnly ?? false)></textarea>
    @else
        <input name="{{ $field }}" type="{{ $type ?? 'text' }}" @readonly($readOnly ?? false)
               @required($required ?? false)
               @isset($list) list="{{ $list }}" autocomplete="off" @endisset
               @isset($min) min="{{ $min }}" @endisset
               @isset($step) step="{{ $step }}" @endisset>
    @endif
</label>
