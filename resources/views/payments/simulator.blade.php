<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $locale === 'ar' ? 'محاكاة الدفع' : 'Payment simulation' }}</title>
        @vite('resources/css/app.css')
    </head>
    <body class="min-h-screen bg-slate-100 px-4 py-10 text-slate-900 antialiased">
        <main class="mx-auto flex min-h-[75vh] max-w-xl items-center justify-center">
            <section class="w-full rounded-3xl bg-white p-6 shadow-xl shadow-slate-200/70 sm:p-10">
                <div class="mb-8 flex items-center gap-4">
                    <div class="grid size-14 shrink-0 place-items-center rounded-2xl bg-indigo-50 text-2xl text-indigo-700" aria-hidden="true">
                        ◈
                    </div>
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-indigo-700">
                            {{ $locale === 'ar' ? 'وِنش' : 'Wensh' }}
                        </p>
                        <h1 class="mt-1 text-2xl font-bold sm:text-3xl">
                            {{ $locale === 'ar' ? 'محاكاة الدفع الإلكتروني' : 'Online payment simulation' }}
                        </h1>
                    </div>
                </div>

                <p class="mb-6 leading-7 text-slate-600">
                    {{ $locale === 'ar' ? 'دي صفحة تجريبية لمحاكاة نتيجة الدفع. مش هيتم سحب أي مبلغ فعلي.' : 'Choose a simulated payment result. No real payment will be charged.' }}
                </p>

                <div class="mb-8 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-600">{{ $locale === 'ar' ? 'رقم الطلب' : 'Order number' }}</span>
                        <span class="font-semibold">#{{ $order->getKey() }}</span>
                    </div>
                    <div class="mt-4 flex items-center justify-between gap-4 border-t border-slate-200 pt-4">
                        <span class="text-slate-600">{{ $locale === 'ar' ? 'الإجمالي' : 'Total' }}</span>
                        <span class="text-xl font-bold tabular-nums">{{ number_format((float) $order->driver_price, 2) }}</span>
                    </div>
                </div>

                @if (session('payment_result') === 'success')
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-medium text-emerald-800" role="status">
                        {{ $locale === 'ar' ? 'تمت محاكاة نجاح الدفع، وأصبحت حالة الطلب والعرض مقبولة.' : 'Payment succeeded. The order and offer are now accepted.' }}
                    </div>
                @elseif (session('payment_result') === 'failure')
                    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 font-medium text-amber-900" role="status">
                        {{ $locale === 'ar' ? 'فشلت محاكاة الدفع. رجعت حالة الطلب والعرض إلى قيد الانتظار.' : 'Payment failed. The order and offer returned to pending.' }}
                    </div>
                @elseif (session('payment_result') === 'already_processed')
                    <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50 p-4 font-medium text-slate-700" role="status">
                        {{ $locale === 'ar' ? 'تمت معالجة نتيجة الدفع من قبل.' : 'This payment attempt has already been processed.' }}
                    </div>
                @endif

                @if ($order->status === \App\Enums\OrderStatus::PendingForPayed)
                    <div class="grid gap-3 sm:grid-cols-2">
                        <form method="POST" action="{{ $successAction }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-emerald-600 px-5 py-4 font-semibold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-200">
                                {{ $locale === 'ar' ? 'محاكاة نجاح الدفع' : 'Simulate successful payment' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ $failureAction }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl border border-rose-200 bg-white px-5 py-4 font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus:ring-4 focus:ring-rose-100">
                                {{ $locale === 'ar' ? 'محاكاة فشل الدفع' : 'Simulate failed payment' }}
                            </button>
                        </form>
                    </div>
                @else
                    <p class="rounded-xl border border-slate-200 bg-slate-50 p-4 font-medium text-slate-700">
                        {{ $locale === 'ar' ? 'حالة الطلب الحالية:' : 'Current order status:' }}
                        <span class="font-bold">{{ $order->status->value }}</span>
                    </p>
                @endif
            </section>
        </main>
    </body>
</html>
