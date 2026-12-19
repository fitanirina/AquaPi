<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuditUserActions
{
    public function handle(Request $request, Closure $next)
    {
        $actor = $request->user();
        $response = $next($request);

        $hasValidationErrors = $request->hasSession() && $request->session()->has('errors');
        if ($actor && ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            && $response->getStatusCode() < 400 && ! $hasValidationErrors) {
            try {
                if (! Schema::hasTable('audit_logs')) return $response;
            } catch (\Throwable $exception) {
                report($exception);
                return $response;
            }
            $route = $request->route();
            $routeName = $route && $route->getName() ? $route->getName() : null;
            $action = $this->describeAction($request->method(), $routeName, $request->path());
            $subjectType = null;
            $subjectId = null;
            if ($route) {
                foreach ($route->parameters() as $parameter) {
                    if (is_object($parameter) && method_exists($parameter, 'getKey')) {
                        $subjectType = class_basename($parameter);
                        $subjectId = (string) $parameter->getKey();
                        break;
                    }
                }
            }

            try {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'exploitation_id' => $actor->exploitation_id,
                    'event' => $action.($subjectType ? ' — '.$subjectType.($subjectId ? ' #'.$subjectId : '') : ''),
                    'route_name' => $routeName,
                    'method' => $request->method(),
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return $response;
    }

    private function describeAction($method, $routeName, $path)
    {
        $labels = [
            'operations.aquamap.update' => 'Position AquaMap modifiée',
            'operations.commercial.clients.store' => 'Client créé',
            'operations.commercial.orders.store' => 'Commande commerciale créée',
            'operations.commercial.orders.update' => 'Commande commerciale modifiée',
            'operations.commercial.payments.store' => 'Paiement de facture enregistré',
            'operations.alertes.resolve' => 'Alerte résolue',
            'operations.water.measurements.store' => 'Mesure de qualité enregistrée',
            'operations.water.thresholds.store' => 'Seuil de qualité modifié',
            'operations.water.sensors.store' => 'Capteur créé',
            'operations.water.sensors.update' => 'État du capteur modifié',
            'operations.water.sensors.secret.rotate' => 'Secret de capteur renouvelé',
            'operations.water.sensors.secret.revoke' => 'Secret de capteur révoqué',
            'operations.stocks.mouvements.store' => 'Mouvement de stock enregistré',
            'operations.finances.store' => 'Opération financière enregistrée',
            'operations.recoltes.store' => 'Récolte enregistrée',
            'operations.activites.store' => 'Activité de production enregistrée',
            'operations.campagnes.store' => 'Campagne créée',
            'operations.campagnes.update' => 'Campagne modifiée',
            'operations.bassins.store' => 'Bassin créé',
            'operations.bassins.update' => 'Bassin modifié',
            'operations.bassins.destroy' => 'Bassin supprimé',
            'operations.users.store' => 'Utilisateur d’exploitation créé',
            'operations.users.status' => 'Statut utilisateur modifié',
            'profile.update' => 'Profil modifié',
            'profile.password' => 'Mot de passe modifié',
            'logout' => 'Déconnexion',
        ];

        if ($routeName && isset($labels[$routeName])) {
            return $labels[$routeName];
        }

        $verb = ['POST' => 'Création/action', 'PUT' => 'Modification', 'PATCH' => 'Modification', 'DELETE' => 'Suppression'][$method] ?? 'Écriture';
        return $verb.' · '.substr((string) ($routeName ?: $path), 0, 75);
    }
}
