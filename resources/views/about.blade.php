@extends('layouts.app')

@section('content')
<main class="pt-90 pt-md-5">
  <div class="mb-4 pb-4"></div>

  <section class="about-us container">
    <div class="mw-930">
      <h2 class="page-title">ABOUT US</h2>
    </div>

    <div class="about-us__content pb-5 mb-5">
      <div class="row g-5 align-items-center mb-5">
        <div class="col-lg-6">
          <img
            loading="lazy"
            class="w-100 h-auto"
            src="{{ asset('assets/images/home/demo3/category_9.jpg') }}"
            width="690"
            height="665"
            alt="About Surfside Media"
          >
        </div>
        <div class="col-lg-6">
          <h3 class="mb-4">Who We Are</h3>
          <p class="mb-4">
            Surfside Media is an online store built to make shopping simple, fast, and enjoyable.
            We bring together quality products, trusted brands, and a smooth checkout experience so
            you can find what you need without the hassle.
          </p>
          <p class="mb-0">
            From everyday essentials to featured collections, our goal is to offer a curated
            selection with clear pricing, secure orders, and reliable customer support.
          </p>
        </div>
      </div>

      <div class="row g-4 mb-5">
        <div class="col-md-4">
          <h5 class="mb-3">Our Mission</h5>
          <p class="mb-0">
            To deliver a modern ecommerce experience where customers can discover products easily,
            shop with confidence, and receive excellent service from start to finish.
          </p>
        </div>
        <div class="col-md-4">
          <h5 class="mb-3">Our Vision</h5>
          <p class="mb-0">
            To become a trusted destination for online shopping by combining carefully selected
            products, fair value, and a customer-first approach.
          </p>
        </div>
        <div class="col-md-4">
          <h5 class="mb-3">What We Offer</h5>
          <p class="mb-0">
            A full catalog of products across categories and brands, secure cart and checkout,
            order tracking, wishlist support, and helpful contact options whenever you need us.
          </p>
        </div>
      </div>

      <div class="row g-5 align-items-center">
        <div class="col-lg-6 order-lg-2">
          <img
            loading="lazy"
            class="w-100 h-auto"
            src="{{ asset('assets/images/home/demo3/category_10.jpg') }}"
            width="690"
            height="665"
            alt="Why shop with us"
          >
        </div>
        <div class="col-lg-6 order-lg-1">
          <h3 class="mb-4">Why Shop With Us</h3>
          <ul class="list-unstyled mb-4">
            <li class="mb-3">Wide range of products from popular brands and categories</li>
            <li class="mb-3">Easy search, filters, and product details to help you decide</li>
            <li class="mb-3">Secure cart, coupons, and a simple checkout process</li>
            <li class="mb-3">Order history and support through our contact page</li>
          </ul>
          <a href="{{ route('shop.index') }}" class="btn btn-primary">Shop Now</a>
          <a href="{{ route('home.contact') }}" class="btn btn-outline-primary ms-2">Contact Us</a>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection
