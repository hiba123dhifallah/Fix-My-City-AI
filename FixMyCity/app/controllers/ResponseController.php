<?php
declare(strict_types=1);

/** Réponses des agents aux citoyens. */
final class ResponseController extends Controller
{
    public function index(): void
    {
        $q = $this->query('q');
        $this->render('agent/responses', [
            'title'      => 'Mes réponses',
            'q'          => $q,
            'pagination' => Response::paginateByAgent((int) auth_id(), $this->page(), $q),
        ]);
    }

    public function store(int $complaintId): void
    {
        $complaint = $this->findOr404(Complaint::find($complaintId));
        $this->denyUnless(Complaint::agentCanManage($complaint, auth_user()));

        $message = $this->input('message');
        $v = Validator::make(['message' => $message], ['message' => 'required|min:5|max:3000'], ['message' => 'Réponse']);
        if ($v->fails()) {
            $this->backWithErrors($v->errors(), $_POST);
        }

        Response::create(['complaint_id' => $complaintId, 'user_id' => auth_id(), 'message' => $message]);
        if ($complaint['agent_id'] === null && has_role('agent')) {
            Complaint::update($complaintId, ['agent_id' => auth_id()]);
        }
        notify(
            (int) $complaint['user_id'],
            'Nouvelle réponse à votre réclamation',
            'Un agent municipal a répondu à votre réclamation ' . $complaint['reference'] . '.',
            '/citoyen/reclamations/' . $complaintId,
            'success'
        );
        log_activity('Réponse envoyée', $complaint['reference']);
        flash('success', msg('response.added'));
        redirect('/agent/reclamations/' . $complaintId . '#reponses');
    }
}
