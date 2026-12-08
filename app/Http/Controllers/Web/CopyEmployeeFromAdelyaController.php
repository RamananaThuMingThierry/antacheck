<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\AdelyaApiException;
use App\Exceptions\AdelyaUnavailableException;
use App\Exceptions\EmployeeCardAlreadyExistsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\CopyEmployeeFromAdelyaRequest;
use App\Http\Resources\AdelyaCustomerResource;
use App\Services\CopyEmployeeFromAdelyaService;
use Illuminate\Http\JsonResponse;

class CopyEmployeeFromAdelyaController extends Controller
{
    public function __invoke(CopyEmployeeFromAdelyaRequest $request, CopyEmployeeFromAdelyaService $service): JsonResponse
    {
        $organization = $request->user()->organizationAdminOrganization();

        if ($organization === null) {
            return response()->json([
                'success' => false,
                'code' => 'forbidden',
                'message' => 'Vous ne pouvez pas consulter les employés de cette organisation.',
            ], 403);
        }

        try {
            $customer = $service->findEmployeeCandidate($organization, $request->validated('cardNumber'));
        } catch (EmployeeCardAlreadyExistsException) {
            return response()->json([
                'success' => false,
                'code' => 'employee_already_exists',
                'message' => 'Un employé possède déjà ce numéro de carte dans votre organisation.',
            ], 409);
        } catch (AdelyaUnavailableException) {
            return response()->json([
                'success' => false,
                'code' => 'adelya_unavailable',
                'message' => 'Le service Adelya est momentanément indisponible.',
            ], 503);
        } catch (AdelyaApiException) {
            return response()->json([
                'success' => false,
                'code' => 'adelya_error',
                'message' => 'Adelya n’a pas pu traiter la recherche.',
            ], 502);
        }

        if ($customer === null) {
            return response()->json([
                'success' => false,
                'code' => 'member_not_found',
                'message' => 'Aucun client trouvé dans Adelya pour ce numéro de carte.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Informations du client récupérées avec succès.',
            'data' => AdelyaCustomerResource::make($customer)->resolve($request),
        ]);
    }
}
