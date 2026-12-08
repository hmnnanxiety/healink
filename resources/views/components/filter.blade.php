@props(['name','label','options'])
<label>{{ $label }}<select name="{{ $name }}"><option value="">Semua {{ strtolower($label) }}</option>@foreach($options as $option)<option value="{{ $option }}" @selected(request($name)===$option)>{{ $option }}</option>@endforeach</select></label>
