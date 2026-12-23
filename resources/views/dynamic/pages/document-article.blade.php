@extends('dynamic.layouts.layout')

@section('content')
  @include('dynamic.component.banner')
  <section class="middle">
    <div class="wrapper">
      <div class="middle__search">
        <form action="">
          <div class="row">
            <div class="column column-65">
              <label for="">{{ lang::translate('document.search-majalah.title') }}</label>
              <input type="text" name="search" value="{{ request()->query('search') }}" placeholder="{{ lang::translate('document.search-majalah.placeholder') }}">
            </div>
            <div class="column column-20">
              <label for="">{{ lang::translate('document.search-majalah.form-title.year') }}</label>
              <select name="year" id="">
                <option value="" disabled selected>{{ lang::translate('document.search-majalah.form-placeholder.year') }}</option>
                @foreach ($years as $data)
                <option value="{{ $data->tahun_terbit }}" @selected($data->tahun_terbit == request()->query('year'))>{{ $data->tahun_terbit }}</option>
                @endforeach
              </select>
            </div>
            <div class="column column-15">
              <button type="submit" class="button-icon button-gradient">
                {{ lang::translate('document.search-majalah.button') }}
                <i class="wa-icon wa-ic-search-outline"></i>
              </button>
            </div>
          </div>
        </form>
      </div>
      @include('dynamic.component.document-list-bar', ['documents' => $documents, 'defaultCategory' => 'Artikel Hukum'])
      {{ $documents->appends(request()->query())->links('dynamic.component.pagination') }}
    </div>
  </section>
  
  @push('head')
    <link rel="stylesheet" type="text/css" href="{{ Vite::asset('resources/assets/sass/pages/document.scss')}}" preload>
  @endpush
  @push('footer')
    {{-- <script type="module" async type="text/javascript" src="{{ Vite::asset('resources/assets/js/.js') }}"></script> --}}
  @endpush
@endsection
