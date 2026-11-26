<x-app-layout>

@include('library.book-copies._form_styles')

<style>
    .sm-copy-page {
        max-width: 1100px;
        margin: 0 auto;
        padding: 22px;
    }

    .sm-copy-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 15px;
        margin-bottom: 20px;
    }

    .sm-copy-page-header h2 {
        margin: 0 0 5px;
        color: #19364e;
        font-size: 20px;
        font-weight: 700;
    }

    .sm-copy-page-header p {
        margin: 0;
        color: #778597;
        font-size: 13px;
    }

    .sm-copy-panel {
        overflow: hidden;
        background: #fff;
        border: 1px solid #e4eaf0;
        border-radius: 10px;
        box-shadow: 0 3px 12px rgba(20, 45, 70, .04);
    }

    .sm-copy-panel-head {
        padding: 16px 20px;
        border-bottom: 1px solid #e9edf2;
    }

    .sm-copy-panel-head h3 {
        margin: 0;
        color: #263746;
        font-size: 15px;
        font-weight: 700;
    }

    .sm-copy-panel-body {
        padding: 22px;
    }

    @media(max-width: 650px) {
        .sm-copy-page {
            padding: 14px;
        }

        .sm-copy-page-header {
            flex-direction: column;
        }

        .sm-copy-panel-body {
            padding: 16px;
        }
    }
</style>

<div class="sm-copy-page">
    <div class="sm-copy-page-header">
        <div>
            <h2>Edit Book Copy</h2>
            <p>Update the details for accession number {{ $bookCopy->accession_number }}.</p>
        </div>
    </div>

    <div class="sm-copy-panel">
        <div class="sm-copy-panel-head">
            <h3>Book Copy Information</h3>
        </div>

        <div class="sm-copy-panel-body">
            <form action="{{ route('library.book-copies.update', $bookCopy) }}" method="POST">
                @csrf
                @method('PUT')

                @include('library.book-copies._form')
            </form>
        </div>
    </div>
</div>
</x-app-layout>
