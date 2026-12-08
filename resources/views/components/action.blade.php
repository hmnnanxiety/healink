@props(['variant'=>'primary'])
<button {{ $attributes->class(['action',$variant])->merge(['type'=>'submit']) }}>{{ $slot }}</button>
