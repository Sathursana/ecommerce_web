@extends('layouts.app')

@section('content')
<style>
  .contact-field-error {
    display: block;
    color: #dc3545 !important;
    font-size: 13px;
    margin-top: 6px;
    line-height: 1.4;
  }
  .contact-us__form .form-control.is-invalid,
  .contact-us__form textarea.is-invalid {
    border-color: #dc3545 !important;
  }
</style>

<main class="pt-90">
    <div class="mb-4 pb-4"></div>
    <section class="contact-us container">
      <div class="mw-930">
        <h2 class="page-title">CONTACT US</h2>
      </div>
    </section>

    <hr class="mt-2 text-secondary" />
    <div class="mb-4 pb-4"></div>

    <section class="contact-us container">
      <div class="mw-930">
        <div class="contact-us__form">
          @if (Session::has('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ Session::get('success') }}
            </div>
          @endif

          <form name="contact-us-form" action="{{ route('home.contact.store') }}" method="POST">
            @csrf

            <h3 class="mb-5">Get In Touch</h3>

            <div class="mb-4">
              <div class="form-floating">
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="contact_us_name" name="name" placeholder="Name *" value="{{ old('name') }}">
                <label for="contact_us_name">Name *</label>
              </div>
              @error('name')
                <span class="contact-field-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="mb-4">
              <div class="form-floating">
                <input type="text" class="form-control @error('phone') is-invalid @enderror" id="contact_us_phone" name="phone" placeholder="Phone *" value="{{ old('phone') }}">
                <label for="contact_us_phone">Phone *</label>
              </div>
              @error('phone')
                <span class="contact-field-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="mb-4">
              <div class="form-floating">
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="contact_us_email" name="email" placeholder="Email address *" value="{{ old('email') }}">
                <label for="contact_us_email">Email address *</label>
              </div>
              @error('email')
                <span class="contact-field-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="mb-4">
              <textarea class="form-control form-control_gray @error('comment') is-invalid @enderror" id="contact_us_comment" name="comment" placeholder="Your Message" cols="30" rows="8">{{ old('comment') }}</textarea>
              @error('comment')
                <span class="contact-field-error">{{ $message }}</span>
              @enderror
            </div>

            <div class="my-4">
              <button type="submit" class="btn btn-primary">Submit</button>
            </div>
          </form>
        </div>
      </div>
    </section>
</main>
@endsection
