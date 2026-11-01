@include('auth.auth-sliding', [
    'openRegister' => true,
    'isMerchant' => $isMerchant ?? (request('portal') === 'merchant'),
])
