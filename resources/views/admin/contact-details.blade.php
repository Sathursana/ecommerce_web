@extends('layouts.admin')

@section('content')
<div class="main-content-inner">
    <div class="main-content-wrap">
        <div class="flex items-center flex-wrap justify-between gap20 mb-27">
            <h3>Contact Details</h3>
            <ul class="breadcrumbs flex items-center flex-wrap justify-start gap10">
                <li>
                    <a href="{{ route('admin.index') }}">
                        <div class="text-tiny">Dashboard</div>
                    </a>
                </li>
                <li>
                    <i class="icon-chevron-right"></i>
                </li>
                <li>
                    <a href="{{ route('admin.contacts') }}">
                        <div class="text-tiny">Contacts</div>
                    </a>
                </li>
                <li>
                    <i class="icon-chevron-right"></i>
                </li>
                <li>
                    <div class="text-tiny">Details</div>
                </li>
            </ul>
        </div>

        <div class="wg-box">
            <div class="flex items-center justify-between gap10 flex-wrap mb-20">
                <h5>Message #{{ $contact->id }}</h5>
                <a class="tf-button style-1 w208" href="{{ route('admin.contacts') }}">Back</a>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-order-info">
                    <tbody>
                        <tr>
                            <th>Name</th>
                            <td>{{ $contact->name }}</td>
                            <th>Phone</th>
                            <td>{{ $contact->phone }}</td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td colspan="3">{{ $contact->email }}</td>
                        </tr>
                        <tr>
                            <th>Date</th>
                            <td colspan="3">{{ $contact->created_at ? $contact->created_at->format('Y-m-d H:i') : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Comment</th>
                            <td colspan="3">{{ $contact->comment }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bot mt-4">
                <form action="{{ route('admin.contact.delete', ['id' => $contact->id]) }}" method="POST" class="delete-form">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="tf-button w208 text-danger delete">Delete Message</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('.delete').on('click', function (e) {
            e.preventDefault();

            const form = $(this).closest('form');

            swal({
                title: "Are you sure?",
                text: "Do you want to delete this contact message?",
                icon: "warning",
                buttons: ["No", "Yes"],
                dangerMode: true
            }).then(function (willDelete) {
                if (willDelete) {
                    form.submit();
                }
            });
        });
    });
</script>
@endpush
