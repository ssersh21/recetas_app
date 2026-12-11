package com.sergio.proyectov1.recipes;

import android.Manifest;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Bundle;
import android.speech.RecognitionListener;
import android.speech.RecognizerIntent;
import android.speech.SpeechRecognizer;
import android.speech.tts.TextToSpeech;
import android.speech.tts.UtteranceProgressListener;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowManager;
import android.widget.TextView;
import android.widget.Toast;

import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.core.content.ContextCompat;
import androidx.fragment.app.Fragment;

import com.google.android.material.appbar.MaterialToolbar;
import com.google.android.material.floatingactionbutton.ExtendedFloatingActionButton;
import com.google.android.material.progressindicator.LinearProgressIndicator;
import com.sergio.proyectov1.R;

import java.text.Normalizer;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

/**
 * Manos libres: muestra un paso a la vez, lo lee en voz alta (TextToSpeech) y
 * escucha comandos (SpeechRecognizer): "siguiente"/"avanza", "anterior"/"atrás", "repetir", "salir".
 * El micrófono se activa y desactiva con el botón; la pantalla no se apaga.
 */
public class HandsFreeFragment extends Fragment {

    private static final String ARG_TITLE = "titulo";
    private static final String ARG_STEPS = "pasos";
    private static final String UTTERANCE = "paso";

    public static HandsFreeFragment newInstance(String title, ArrayList<String> steps) {
        HandsFreeFragment f = new HandsFreeFragment();
        Bundle b = new Bundle();
        b.putString(ARG_TITLE, title);
        b.putStringArrayList(ARG_STEPS, steps);
        f.setArguments(b);
        return f;
    }

    private List<String> steps = new ArrayList<>();
    private int current = 0;

    private TextView tvProgress, tvStep, tvStatus;
    private LinearProgressIndicator progress;
    private ExtendedFloatingActionButton fabMic;

    private TextToSpeech tts;
    private boolean ttsReady = false;
    private SpeechRecognizer recognizer;
    private boolean micOn = false;
    private boolean speaking = false;

    private final ActivityResultLauncher<String> askMicPermission =
            registerForActivityResult(new ActivityResultContracts.RequestPermission(), granted -> {
                if (granted) {
                    setMic(true);
                } else {
                    Toast.makeText(requireContext(),
                            "El modo manos libres requiere permiso de micrófono", Toast.LENGTH_LONG).show();
                }
            });

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        return inflater.inflate(R.layout.fragment_hands_free, container, false);
    }

    @Override
    public void onViewCreated(@NonNull View view, @Nullable Bundle savedInstanceState) {
        super.onViewCreated(view, savedInstanceState);
        Bundle args = getArguments();
        if (args != null && args.getStringArrayList(ARG_STEPS) != null) {
            steps = args.getStringArrayList(ARG_STEPS);
        }

        MaterialToolbar toolbar = view.findViewById(R.id.hands_free_toolbar);
        toolbar.setTitle(args != null ? args.getString(ARG_TITLE, "Modo cocina") : "Modo cocina");
        toolbar.setNavigationOnClickListener(v -> exit());

        tvProgress = view.findViewById(R.id.tv_hf_progress);
        tvStep = view.findViewById(R.id.tv_hf_step);
        tvStatus = view.findViewById(R.id.tv_hf_status);
        progress = view.findViewById(R.id.progress_hf);
        fabMic = view.findViewById(R.id.fab_hf_mic);

        view.findViewById(R.id.btn_hf_prev).setOnClickListener(v -> go(current - 1));
        view.findViewById(R.id.btn_hf_next).setOnClickListener(v -> go(current + 1));
        view.findViewById(R.id.btn_hf_repeat).setOnClickListener(v -> speakCurrent());
        fabMic.setOnClickListener(v -> {
            if (micOn) setMic(false);
            else if (hasMicPermission()) setMic(true);
            else askMicPermission.launch(Manifest.permission.RECORD_AUDIO);
        });

        if (!SpeechRecognizer.isRecognitionAvailable(requireContext())) {
            fabMic.setVisibility(View.GONE);
        }

        tts = new TextToSpeech(requireContext(), status -> {
            if (status != TextToSpeech.SUCCESS || !isAdded()) return;
            int r = tts.setLanguage(new Locale("es", "MX"));
            if (r == TextToSpeech.LANG_MISSING_DATA || r == TextToSpeech.LANG_NOT_SUPPORTED) {
                tts.setLanguage(new Locale("es"));
            }
            tts.setOnUtteranceProgressListener(new UtteranceProgressListener() {
                @Override public void onStart(String id) { speaking = true; }
                @Override public void onDone(String id) { afterSpeaking(); }
                @Override public void onError(String id) { afterSpeaking(); }
            });
            ttsReady = true;
            speakCurrent();
        });

        show();
    }

    @Override
    public void onResume() {
        super.onResume();
        requireActivity().getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
    }

    @Override
    public void onPause() {
        super.onPause();
        requireActivity().getWindow().clearFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
        setMic(false);
        if (tts != null) tts.stop();
    }

    @Override
    public void onDestroyView() {
        if (recognizer != null) {
            recognizer.destroy();
            recognizer = null;
        }
        if (tts != null) {
            tts.shutdown();
            tts = null;
        }
        super.onDestroyView();
    }

    // ------------------------------------------------------------------ Pasos

    private void go(int index) {
        if (steps.isEmpty()) return;
        // RQNF7.2.2 y RQNF7.3.2: en el último o el primer paso se queda donde está
        if (index >= steps.size()) {
            notice("Último paso de la receta");
            return;
        }
        if (index < 0) {
            notice("Primer paso de la receta");
            return;
        }
        current = index;
        show();
        speakCurrent();
    }

    private void show() {
        if (steps.isEmpty()) {
            tvProgress.setText("Esta receta no tiene pasos");
            tvStep.setText("");
            return;
        }
        tvProgress.setText(String.format(Locale.getDefault(), "Paso %d de %d", current + 1, steps.size()));
        tvStep.setText(steps.get(current));
        progress.setMax(steps.size());
        progress.setProgressCompat(current + 1, true);
        if (!micOn) status("Activa la voz para cambiar de paso sin tocar el teléfono");
    }

    private void speakCurrent() {
        if (steps.isEmpty()) return;
        say("Paso " + (current + 1) + ". " + steps.get(current));
    }

    private void say(String text) {
        if (!ttsReady || tts == null) return;
        // Mientras habla no se escucha (si no, el micrófono oiría la propia voz del teléfono)
        if (recognizer != null) recognizer.cancel();
        speaking = true;
        tts.speak(text, TextToSpeech.QUEUE_FLUSH, null, UTTERANCE);
    }

    private void afterSpeaking() {
        speaking = false;
        if (!isAdded()) return;
        requireActivity().runOnUiThread(() -> {
            if (micOn) listen();
        });
    }

    // ------------------------------------------------------------------ Voz

    private boolean hasMicPermission() {
        return ContextCompat.checkSelfPermission(requireContext(), Manifest.permission.RECORD_AUDIO)
                == PackageManager.PERMISSION_GRANTED;
    }

    private void setMic(boolean on) {
        micOn = on;
        if (fabMic != null) {
            fabMic.setText(on ? "Desactivar voz" : "Activar voz");
            fabMic.setIconResource(on ? com.sergio.proyectov1.R.drawable.ic_close : com.sergio.proyectov1.R.drawable.ic_mic);
        }
        if (on) {
            if (recognizer == null) createRecognizer();
            if (!speaking) listen();
        } else {
            if (recognizer != null) recognizer.cancel();
            if (isAdded() && tvStatus != null) status("Voz desactivada");
        }
    }

    private void createRecognizer() {
        recognizer = SpeechRecognizer.createSpeechRecognizer(requireContext());
        recognizer.setRecognitionListener(new RecognitionListener() {
            @Override public void onReadyForSpeech(Bundle params) {
                status("Escuchando… di «siguiente», «avanza», «anterior», «atrás», «repetir» o «salir»");
            }
            @Override public void onBeginningOfSpeech() { }
            @Override public void onRmsChanged(float rmsdB) { }
            @Override public void onBufferReceived(byte[] buffer) { }
            @Override public void onEndOfSpeech() { }
            @Override public void onPartialResults(Bundle partialResults) { }
            @Override public void onEvent(int eventType, Bundle params) { }

            @Override
            public void onError(int error) {
                // Sin voz o no se entendió: se vuelve a escuchar mientras el micrófono siga activo
                if (micOn && !speaking && isAdded()) tvStep.postDelayed(() -> {
                    if (micOn && !speaking) listen();
                }, 400);
            }

            @Override
            public void onResults(Bundle results) {
                ArrayList<String> heard = results.getStringArrayList(SpeechRecognizer.RESULTS_RECOGNITION);
                if (!handle(heard) && micOn && !speaking) listen();
            }
        });
    }

    private void listen() {
        if (recognizer == null || !micOn || speaking) return;
        Intent intent = new Intent(RecognizerIntent.ACTION_RECOGNIZE_SPEECH);
        intent.putExtra(RecognizerIntent.EXTRA_LANGUAGE_MODEL, RecognizerIntent.LANGUAGE_MODEL_FREE_FORM);
        intent.putExtra(RecognizerIntent.EXTRA_LANGUAGE, "es-MX");
        intent.putExtra(RecognizerIntent.EXTRA_MAX_RESULTS, 5);
        try {
            recognizer.startListening(intent);
        } catch (Exception e) {
            status("No se pudo usar el micrófono");
        }
    }

    /** @return true si se reconoció un comando (y ya se actuó). */
    private boolean handle(@Nullable List<String> heard) {
        if (heard == null) return false;
        for (String raw : heard) {
            String t = normalize(raw);
            if (t.contains("siguiente") || t.contains("avanza") || t.contains("adelante") || t.contains("proximo")) {
                go(current + 1);
                return true;
            }
            if (t.contains("anterior") || t.contains("atras") || t.contains("regresa")) {
                go(current - 1);
                return true;
            }
            if (t.contains("repet") || t.contains("otra vez") || t.contains("de nuevo")) {
                speakCurrent();
                return true;
            }
            if (t.contains("salir") || t.contains("terminar") || t.contains("cerrar")) {
                exit();
                return true;
            }
        }
        // RQNF7.4: el mensaje dura 2 segundos y el micrófono sigue escuchando
        notice("Comando no reconocido");
        return false;
    }

    private static String normalize(String s) {
        String n = Normalizer.normalize(s.toLowerCase(Locale.ROOT), Normalizer.Form.NFD);
        return n.replaceAll("\\p{InCombiningDiacriticalMarks}+", "");
    }

    /** Mensaje temporal (2 segundos) que también se dice en voz alta. */
    private void notice(String text) {
        status(text);
        say(text);
        if (tvStatus != null) {
            tvStatus.removeCallbacks(restoreStatus);
            tvStatus.postDelayed(restoreStatus, 2000);
        }
    }

    private final Runnable restoreStatus = () -> status(micOn
            ? "Escuchando… di «siguiente», «avanza», «anterior», «atrás», «repetir» o «salir»"
            : "Activa la voz para cambiar de paso sin tocar el teléfono");

    private void status(String text) {
        if (tvStatus != null) tvStatus.setText(text);
    }

    private void exit() {
        setMic(false);
        if (tts != null) tts.stop();
        getParentFragmentManager().popBackStack();
    }
}
