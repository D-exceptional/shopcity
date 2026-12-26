<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Request;
use App\Http\Response;
use App\Http\Rules\Wallet\{
    BulkTransferRequest, CreatePaymentRequest, GetChannelPaymentRequest, GetReferencePaymentRequest,
    GetStatusPaymentRequest, GetStatusPayoutRequest, GetSummaryPaymentRequest, GetTypePaymentRequest,
    GetUserPaymentRequest, RedeemFundRequest, RequestFundRequest, SingleTransferRequest,
    UpdatePaymentDetailRequest, VerifyPaymentAutoRequest, VerifyPaymentManualRequest,
};
use App\Services\Api\Result;
use App\Services\Api\WalletService;

class WalletController extends Controller
{
    public function __construct(
        protected Response $response,
        protected WalletService $service
    ) {}

    public function updateDetails(UpdatePaymentDetailRequest $request): Response
    { 
        $userId  = $request->user()['id'];
        $account = $request->input('account');
        $bank    = $request->input('bank');
        $code    = $request->input('code');
        $result = $this->service->updateDetails($account, $bank, $code, $userId);

        return $this->respond($result);
    }

    public function createPayment(CreatePaymentRequest $request): Response
    { 
        $userId = $request->user()['id'];
        $amount = $request->input('amount');
        $result = $this->service->createPayment($amount, $userId);

        return $this->respond($result);
    }

    public function redeemFunds(RedeemFundRequest $request): Response
    { 
        $itemId  = (int) $request->input('itemId');
        $storeId = (int) $request->input('storeId');
        $status  = $request->input('status');
        $result = $this->service->redeemFunds($itemId, $storeId, $status);

        return $this->respond($result);
    }

    public function requestFunds(RequestFundRequest $request): Response
    {
        $userId    = $request->user()['id'];
        $amount    = $request->input('amount');
        $narration = $request->input('narration');
        $result = $this->service->requestFunds($amount, $narration, $userId);

        return $this->respond($result);
    }

    public function singleTransfer(SingleTransferRequest $request): Response
    {
        $name      = $request->input('name');
        $bank      = $request->input('bank');
        $account   = $request->input('account');
        $amount    = $request->input('amount');
        $narration = $request->input('narration');
        $currency  = $request->input('currency');
        $reference = $request->input('reference');

        $result = $this->service->singleTransfer(
            $name,
            $bank,
            $account,
            $amount,
            $narration,
            $currency,
            $reference
        );

        return $this->respond($result);
    }

    public function bulkTransfer(BulkTransferRequest $request): Response
    {
        $title = $request->input('title');
        $data  = $request->input('bulk_data');
        $result = $this->service->bulkTransfer($title, $data);

        return $this->respond($result);
    }

    public function getByReference(GetReferencePaymentRequest $request): Response
    {
        $type      = $request->input('type');
        $reference = $request->input('reference');
        $result = $this->service->getByReference($type, $reference);

        return $this->respond($result);
    }

    public function getPaymentsByUser(GetUserPaymentRequest $request): Response
    {
        $userId = $request->user()['id'];
        $type   = $request->input('type');
        $page   = (int) $request->input('page');
        $result = $this->service->getPaymentsByUser($type, $page, $userId);

        return $this->respond($result);
    }

    public function getPaymentsByType(GetTypePaymentRequest $request): Response
    {
        $table = $request->input('table');
        $page  = (int) $request->input('page');
        $result = $this->service->getPaymentsByType($table, $page);

        return $this->respond($result);
    }

    public function getPaymentsByStatus(GetStatusPaymentRequest $request): Response
    {
        $table  = $request->input('table');
        $column = $request->input('column');
        $status = $request->input('status');
        $page   = (int) $request->input('page');
        $result = $this->service->getPaymentsByStatus($table, $column, $status, $page);

        return $this->respond($result);
    }

    public function getPayoutsByStatus(GetStatusPayoutRequest $request): Response
    {
        $status = $request->input('status');
        $page   = (int) $request->input('page');
        $result = $this->service->getPayoutsByStatus($status, $page);

        return $this->respond($result);
    }

    public function verifyPayment(VerifyPaymentAutoRequest $request): Response
    {
        $paymentId = $request->input('id');
        $reference = $request->input('reference');
        $result = $this->service->verifyPayment($paymentId, $reference);

        return $this->respond($result);
    }

    /**
     * Helper method to respond with a JSON response based on the Result object.
     */
    private function respond(
        Result $result
    ): Response {

        return $this->response->json(
            $result->toArray(), 
            $result->status()
        );
    }
}
