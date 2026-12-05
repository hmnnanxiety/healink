@props(['title'])
<header class="page-heading">
    <h1>{{ $title }}</h1>
    <p>{{ $slot }}</p>
</header>
