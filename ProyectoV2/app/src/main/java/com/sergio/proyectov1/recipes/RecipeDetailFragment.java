package com.sergio.proyectov1.recipes;

import com.sergio.proyectov1.models.Recipe;
import com.sergio.proyectov1.viewmodels.NutritionViewModel;
import com.sergio.proyectov1.R;

import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageButton;
import android.widget.ImageView;
import android.widget.RatingBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;

import android.widget.LinearLayout;

import com.google.android.material.chip.Chip;
import com.google.android.material.chip.ChipGroup;
import com.google.android.material.dialog.MaterialAlertDialogBuilder;
import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;
import com.sergio.proyectov1.api.ApiHelper;
import com.sergio.proyectov1.feedback.RecipeFeedbackStore;
import com.sergio.proyectov1.plan.PlanStore;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

import java.util.Locale;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.appcompat.widget.Toolbar;
import androidx.fragment.app.Fragment;

import androidx.lifecycle.ViewModelProvider;
import com.sergio.proyectov1.models.FoodItem;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.List;

public class RecipeDetailFragment extends Fragment {

    private static final String ARG_RECIPE = "recipe";
    private Recipe recipe;
    private NutritionViewModel nutritionViewModel;
    private TextView tvMacros;

    public static RecipeDetailFragment newInstance(Recipe recipe) {
        RecipeDetailFragment fragment = new RecipeDetailFragment();
        Bundle args = new Bundle();
        args.putSerializable(ARG_RECIPE, recipe);
        fragment.setArguments(args);
        return fragment;
    }

    @Override
    public void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        if (getArguments() != null) {
            recipe = (Recipe) getArguments().getSerializable(ARG_RECIPE);
        }
    }

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        return inflater.inflate(R.layout.fragment_recipe_detail, container, false);
    }

    @Override
    public void onViewCreated(@NonNull View view, @Nullable Bundle savedInstanceState) {
        super.onViewCreated(view, savedInstanceState);

        ImageView ivImage = view.findViewById(R.id.iv_detail_image);
        TextView tvTitle = view.findViewById(R.id.tv_detail_title);
        TextView tvTime = view.findViewById(R.id.tv_detail_time);
        TextView tvPortions = view.findViewById(R.id.tv_detail_portions);
        TextView tvIngredients = view.findViewById(R.id.tv_detail_ingredients);
        TextView tvSteps = view.findViewById(R.id.tv_detail_steps);
        tvMacros = view.findViewById(R.id.tv_detail_macros);
        Toolbar toolbar = view.findViewById(R.id.detail_toolbar);

        nutritionViewModel = new ViewModelProvider(this).get(NutritionViewModel.class);

        if (recipe != null) {
            ApiHelper.loadImage(ivImage, recipe.getImageUrl(), recipe.getImageRes());
            tvTitle.setText(recipe.getTitle());
            tvTime.setText(recipe.getTime());
            tvPortions.setText(recipe.getPortions());
            tvIngredients.setText(recipe.getIngredients());
            tvSteps.setText(recipe.getSteps());
            
            // Los valores los calcula el servidor con USDA (nombres en inglés guardados en la BD).
            // Antes la app buscaba en USDA con el nombre en español y obtenía alimentos equivocados.
            if (recipe.getCalories() > 0) {
                displayMacros();
            } else {
                tvMacros.setText("Información nutricional no disponible");
            }
        }

        setupFeedback(view);
        if (recipe != null) {
            view.findViewById(R.id.btn_hands_free).setOnClickListener(v -> openHandsFree());
            setupSchedule(view);
            showAuthorTagsAndUtensils(view);
            setupComments(view);
            setupOwnerMenu(toolbar);
        }

        toolbar.setNavigationOnClickListener(v -> {
            if (getActivity() != null) {
                getActivity().getSupportFragmentManager().popBackStack();
            }
        });
    }

    // ============================================================
    // Manos libres
    // ============================================================

    private void openHandsFree() {
        ArrayList<String> steps = new ArrayList<>();
        if (recipe.getSource() != null && recipe.getSource().pasos != null) {
            for (com.sergio.proyectov1.models.RecipeDto.Paso p : recipe.getSource().pasos) {
                if (p.descripcion != null && !p.descripcion.trim().isEmpty()) steps.add(p.descripcion.trim());
            }
        } else if (recipe.getSteps() != null) {
            for (String line : recipe.getSteps().split("\n")) {
                String s = line.replaceFirst("^\\s*\\d+\\.\\s*", "").trim(); // quita "1. "
                if (!s.isEmpty()) steps.add(s);
            }
        }
        if (steps.isEmpty()) {
            Toast.makeText(requireContext(), "Esta receta no tiene pasos", Toast.LENGTH_SHORT).show();
            return;
        }
        // Sirve tanto en la app del usuario como en la del administrador (otro contenedor)
        int container = ((View) requireView().getParent()).getId();
        getParentFragmentManager().beginTransaction()
                .replace(container, HandsFreeFragment.newInstance(recipe.getTitle(), steps))
                .addToBackStack(null)
                .commit();
    }

    // ============================================================
    // Programar en el calendario (tabla plan_comida, igual que el plan semanal)
    // ============================================================

    private void setupSchedule(View view) {
        View btn = view.findViewById(R.id.btn_schedule_recipe);
        if (recipe.getId() <= 0 || ApiHelper.userId(requireContext()) <= 0) {
            btn.setVisibility(View.GONE); // copias, recetas sin publicar o sin sesión
            return;
        }
        btn.setOnClickListener(v -> pickScheduleDate());
    }

    private void pickScheduleDate() {
        java.util.Calendar today = java.util.Calendar.getInstance();
        android.app.DatePickerDialog dialog = new android.app.DatePickerDialog(requireContext(),
                (picker, year, month, day) -> pickScheduleSlot(
                        String.format(Locale.US, "%04d-%02d-%02d", year, month + 1, day)),
                today.get(java.util.Calendar.YEAR), today.get(java.util.Calendar.MONTH),
                today.get(java.util.Calendar.DAY_OF_MONTH));
        dialog.getDatePicker().setMinDate(today.getTimeInMillis() - 1000);
        dialog.setTitle("¿Qué día la vas a cocinar?");
        dialog.show();
    }

    private void pickScheduleSlot(String date) {
        com.sergio.proyectov1.models.UserProfile profile =
                new com.sergio.proyectov1.personalization.ProfileStore(requireContext()).load();
        String[] slots = PlanStore.slots(profile != null ? profile.getMealTimes() : 3);
        new MaterialAlertDialogBuilder(requireContext())
                .setTitle("¿En qué comida?")
                .setItems(slots, (d, which) -> pickScheduleTime(date, slots[which]))
                .show();
    }

    private void pickScheduleTime(String date, String slot) {
        android.app.TimePickerDialog picker = new android.app.TimePickerDialog(requireContext(),
                (view, hour, minute) -> confirmSchedule(date, slot,
                        String.format(Locale.US, "%02d:%02d", hour, minute)),
                PlanStore.defaultHour(slot), 0, true);
        picker.setTitle("¿A qué hora? (" + slot + ")");
        picker.show();
    }

    /** Si ese tiempo ya tenía otra receta, pregunta antes de reemplazarla. */
    private void confirmSchedule(String date, String slot, String time) {
        PlanStore planStore = new PlanStore(requireContext());
        planStore.getDay(date, (day, error) -> {
            if (!isAdded()) return;
            com.sergio.proyectov1.plan.PlannedMeal current = day != null ? day.get(slot) : null;
            if (current != null && current.getRecipeId() != recipe.getId()) {
                new MaterialAlertDialogBuilder(requireContext())
                        .setTitle("¿Reemplazar " + current.getTitle() + "?")
                        .setMessage("Ya tienes esa receta en " + slot + " el " + shortDate(date) + ".")
                        .setNegativeButton("Cancelar", null)
                        .setPositiveButton("Reemplazar", (d, w) -> saveSchedule(planStore, date, slot, time))
                        .show();
            } else {
                saveSchedule(planStore, date, slot, time);
            }
        });
    }

    private void saveSchedule(PlanStore planStore, String date, String slot, String time) {
        planStore.set(date, slot, recipe.getId(), time, (ok, message) -> {
            if (!isAdded()) return;
            Toast.makeText(requireContext(), ok
                    ? "Programada para el " + shortDate(date) + " a las " + time + " (" + slot + "). "
                      + "Lo que te falte aparecerá en tu lista de compras."
                    : message, Toast.LENGTH_LONG).show();
        });
    }

    /** "2026-12-11" -> "11/12/2026" */
    private static String shortDate(String date) {
        String[] p = date.split("-");
        return p.length == 3 ? p[2] + "/" + p[1] + "/" + p[0] : date;
    }

    // ============================================================
    // Autor, etiquetas y utensilios
    // ============================================================

    private void showAuthorTagsAndUtensils(View view) {
        TextView tvDescription = view.findViewById(R.id.tv_detail_description);
        if (recipe.getDescription() != null && !recipe.getDescription().trim().isEmpty()) {
            tvDescription.setText(recipe.getDescription().trim());
            tvDescription.setVisibility(View.VISIBLE);
        }

        TextView tvAuthor = view.findViewById(R.id.tv_detail_author);
        if (recipe.getAuthor() != null && !recipe.getAuthor().isEmpty()) {
            tvAuthor.setText("Por " + recipe.getAuthor()
                    + (recipe.isCopy() ? " · copia guardada (el autor la eliminó)" : ""));
            tvAuthor.setVisibility(View.VISIBLE);
        }

        ChipGroup chips = view.findViewById(R.id.chip_detail_tags);
        chips.removeAllViews();
        for (String tag : recipe.getTags()) {
            Chip chip = new Chip(requireContext());
            chip.setText(tag);
            chip.setClickable(false);
            chip.setChipBackgroundColorResource(R.color.green_light_2);
            chip.setTextColor(requireContext().getColor(R.color.green_dark));
            chip.setChipStrokeWidth(0);
            chips.addView(chip);
        }
        chips.setVisibility(recipe.getTags().isEmpty() ? View.GONE : View.VISIBLE);

        if (!recipe.getUtensils().isEmpty()) {
            TextView title = view.findViewById(R.id.tv_detail_utensils_title);
            TextView list = view.findViewById(R.id.tv_detail_utensils);
            StringBuilder sb = new StringBuilder();
            for (String u : recipe.getUtensils()) {
                if (sb.length() > 0) sb.append("\n");
                sb.append("• ").append(u);
            }
            list.setText(sb);
            title.setVisibility(View.VISIBLE);
            list.setVisibility(View.VISIBLE);
        }
    }

    // ============================================================
    // Editar / eliminar (solo el autor)
    // ============================================================

    // Estrella de favoritos (recetas de otros usuarios)
    @Nullable
    private android.view.MenuItem saveItem;
    private boolean saved = false;

    private void setupSaveMenu(Toolbar toolbar) {
        toolbar.inflateMenu(R.menu.recipe_viewer_menu);
        saveItem = toolbar.getMenu().findItem(R.id.action_save_recipe);
        showSaved(false);
        toolbar.setOnMenuItemClickListener(item -> {
            if (item.getItemId() != R.id.action_save_recipe) return false;
            boolean target = !saved;
            showSaved(target); // respuesta inmediata; se corrige si el servidor falla
            feedbackStore.setSaved(recipe.getId(), target, (ok, message, feedback) -> {
                if (!isAdded()) return;
                if (feedback != null) applyFeedback(feedback);
                else showSaved(!target);
                Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show();
            });
            return true;
        });
    }

    /** Copia de favoritos: la estrella llena solo sirve para quitarla (ya no se puede volver a guardar). */
    private void setupCopyMenu(Toolbar toolbar) {
        toolbar.inflateMenu(R.menu.recipe_viewer_menu);
        saveItem = toolbar.getMenu().findItem(R.id.action_save_recipe);
        showSaved(true);
        toolbar.setOnMenuItemClickListener(item -> {
            if (item.getItemId() != R.id.action_save_recipe) return false;
            new MaterialAlertDialogBuilder(requireContext())
                    .setTitle("¿Quitar de favoritos?")
                    .setMessage("El autor eliminó esta receta. Si quitas tu copia ya no podrás recuperarla.")
                    .setNegativeButton("Cancelar", null)
                    .setPositiveButton("Quitar", (d, w) -> {
                        Map<String, String> p = new HashMap<>();
                        p.put("accion", "quitar_copia");
                        p.put("id_usuario", String.valueOf(ApiHelper.userId(requireContext())));
                        p.put("id_guardado", String.valueOf(recipe.getSource().id_guardado));
                        ApiHelper.post(requireContext(), "favoritos.php", p, (ok, message, body) -> {
                            if (!isAdded()) return;
                            Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show();
                            if (ok) getParentFragmentManager().popBackStack();
                        });
                    })
                    .show();
            return true;
        });
    }

    private void showSaved(boolean value) {
        saved = value;
        if (saveItem == null) return;
        saveItem.setIcon(value ? com.sergio.proyectov1.R.drawable.ic_star : com.sergio.proyectov1.R.drawable.ic_star_border);
        saveItem.setTitle(value ? "Quitar de favoritos" : "Guardar en favoritos");
    }

    private void setupOwnerMenu(Toolbar toolbar) {
        if (recipe.isCopy()) {
            setupCopyMenu(toolbar);
            return;
        }
        int me = ApiHelper.userId(requireContext());
        if (recipe.getId() <= 0 || me <= 0) return;
        if (recipe.getOwnerId() != me) {
            setupSaveMenu(toolbar);
            return;
        }

        toolbar.inflateMenu(R.menu.recipe_owner_menu);
        toolbar.setOnMenuItemClickListener(item -> {
            if (item.getItemId() == R.id.action_edit_recipe) {
                if (recipe.getSource() == null) {
                    Toast.makeText(requireContext(), "Vuelve a abrir la receta desde el inicio para editarla",
                            Toast.LENGTH_LONG).show();
                    return true;
                }
                getParentFragmentManager().beginTransaction()
                        .replace(R.id.frame_container, CreateRecipeFragment.newInstanceForEdit(recipe.getSource()))
                        .addToBackStack(null)
                        .commit();
                return true;
            }
            if (item.getItemId() == R.id.action_delete_recipe) {
                confirmDelete();
                return true;
            }
            return false;
        });
    }

    private void confirmDelete() {
        new MaterialAlertDialogBuilder(requireContext())
                .setTitle("¿Eliminar \"" + recipe.getTitle() + "\"?")
                .setMessage("También se borrarán sus comentarios, calificaciones y su lugar en los planes. "
                        + "Esta acción no se puede deshacer.")
                .setNegativeButton("Cancelar", null)
                .setPositiveButton("Eliminar", (d, w) -> {
                    Map<String, String> p = new HashMap<>();
                    p.put("id_usuario", String.valueOf(ApiHelper.userId(requireContext())));
                    p.put("id_receta", String.valueOf(recipe.getId()));
                    ApiHelper.post(requireContext(), "eliminar_receta.php", p, (ok, message, body) -> {
                        if (!isAdded()) return;
                        Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show();
                        if (ok) getParentFragmentManager().popBackStack();
                    });
                })
                .show();
    }

    // ============================================================
    // Comentarios (tabla comentario)
    // ============================================================

    private LinearLayout commentsContainer;
    private TextView tvCommentsEmpty;

    /** La receta es del usuario con sesión iniciada. */
    private boolean isOwnRecipe() {
        int me = ApiHelper.userId(requireContext());
        return me > 0 && recipe.getOwnerId() == me;
    }

    private void setupComments(View view) {
        commentsContainer = view.findViewById(R.id.container_comments);
        tvCommentsEmpty = view.findViewById(R.id.tv_detail_comments_empty);
        TextInputLayout til = view.findViewById(R.id.til_comment);
        TextInputEditText et = view.findViewById(R.id.et_comment);
        ImageButton btnSend = view.findViewById(R.id.btn_send_comment);

        if (recipe.getId() <= 0) {
            til.setEnabled(false);
            btnSend.setEnabled(false);
            tvCommentsEmpty.setText(recipe.isCopy()
                    ? "El autor eliminó esta receta; conservas una copia en tus favoritos"
                    : "Esta receta todavía no está publicada");
            return;
        }
        // El autor lee los comentarios de su receta, pero no comenta en ella
        if (isOwnRecipe()) {
            til.setVisibility(View.GONE);
            btnSend.setVisibility(View.GONE);
        }

        btnSend.setOnClickListener(v -> {
            String text = et.getText() == null ? "" : et.getText().toString().trim();
            if (text.isEmpty()) {
                til.setError("Escribe un comentario");
                return;
            }
            til.setError(null);
            btnSend.setEnabled(false);
            Map<String, String> p = new HashMap<>();
            p.put("accion", "crear");
            p.put("id_usuario", String.valueOf(ApiHelper.userId(requireContext())));
            p.put("id_receta", String.valueOf(recipe.getId()));
            p.put("comentario", text);
            ApiHelper.post(requireContext(), "comentarios.php", p, (ok, message, body) -> {
                if (!isAdded()) return;
                btnSend.setEnabled(true);
                if (ok) {
                    et.setText("");
                    loadComments();
                } else {
                    til.setError(message);
                }
            });
        });

        loadComments();
    }

    private void loadComments() {
        ApiHelper.get(requireContext(), "comentarios.php?id_receta=" + recipe.getId(), (ok, message, body) -> {
            if (!isAdded()) return;
            commentsContainer.removeAllViews();
            if (!ok || body == null) {
                tvCommentsEmpty.setText(message);
                tvCommentsEmpty.setVisibility(View.VISIBLE);
                return;
            }
            try {
                JSONArray array = new JSONArray(body);
                int me = ApiHelper.userId(requireContext());
                LayoutInflater inflater = LayoutInflater.from(requireContext());
                for (int i = 0; i < array.length(); i++) {
                    JSONObject c = array.getJSONObject(i);
                    View row = inflater.inflate(R.layout.item_comment, commentsContainer, false);
                    ((TextView) row.findViewById(R.id.tv_comment_author)).setText(c.optString("autor"));
                    ((TextView) row.findViewById(R.id.tv_comment_text)).setText(c.optString("comentario"));
                    ((TextView) row.findViewById(R.id.tv_comment_date)).setText(prettyDate(c.optString("fecha")));
                    if (c.optInt("id_usuario") == me) {
                        View btnDelete = row.findViewById(R.id.btn_delete_comment);
                        btnDelete.setVisibility(View.VISIBLE);
                        int commentId = c.optInt("id_comentario");
                        btnDelete.setOnClickListener(v -> deleteComment(commentId));
                    }
                    commentsContainer.addView(row);
                }
                tvCommentsEmpty.setText("Sé el primero en comentar");
                tvCommentsEmpty.setVisibility(array.length() == 0 ? View.VISIBLE : View.GONE);
            } catch (Exception e) {
                tvCommentsEmpty.setText("No se pudieron cargar los comentarios");
                tvCommentsEmpty.setVisibility(View.VISIBLE);
            }
        });
    }

    private void deleteComment(int commentId) {
        new MaterialAlertDialogBuilder(requireContext())
                .setTitle("¿Borrar tu comentario?")
                .setNegativeButton("Cancelar", null)
                .setPositiveButton("Borrar", (d, w) -> {
                    Map<String, String> p = new HashMap<>();
                    p.put("accion", "eliminar");
                    p.put("id_usuario", String.valueOf(ApiHelper.userId(requireContext())));
                    p.put("id_comentario", String.valueOf(commentId));
                    ApiHelper.post(requireContext(), "comentarios.php", p, (ok, message, body) -> {
                        if (!isAdded()) return;
                        if (!ok) Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show();
                        loadComments();
                    });
                })
                .show();
    }

    /** RQNF8.4: "2026-11-27 09:25:51" -> "27/11/2026 09:25" */
    private static String prettyDate(String sqlDate) {
        if (sqlDate == null || sqlDate.length() < 10) return "";
        String[] p = sqlDate.substring(0, 10).split("-");
        String date = p.length == 3 ? p[2] + "/" + p[1] + "/" + p[0] : sqlDate;
        return sqlDate.length() >= 16 ? date + " " + sqlDate.substring(11, 16) : date;
    }

    // ============================================================
    // Calificación y reporte (se guardan en la BD)
    // ============================================================

    private static final String[] REPORT_REASONS = {
            "Contenido inapropiado",
            "Imagen inapropiada",
            "Receta incorrecta o peligrosa",
            "Spam o publicidad",
            "Otro"
    };

    private RecipeFeedbackStore feedbackStore;
    private RatingBar rbRating;
    private TextView tvRatingLabel;
    private ImageButton btnReport;

    private void setupFeedback(View view) {
        rbRating = view.findViewById(R.id.rb_detail_rating);
        tvRatingLabel = view.findViewById(R.id.tv_detail_rating_label);
        btnReport = view.findViewById(R.id.btn_detail_report);
        if (recipe == null || rbRating == null || btnReport == null) return;

        feedbackStore = new RecipeFeedbackStore(requireContext());

        // RQNF8.1.2: el autor no califica ni reporta su propia receta (solo ve el promedio)
        if (isOwnRecipe()) {
            rbRating.setIsIndicator(true);
            btnReport.setVisibility(View.GONE);
            showAverage(recipe.getRatingAverage(), recipe.getRatingCount());
            return;
        }

        if (recipe.getId() <= 0) {
            rbRating.setIsIndicator(true);
            btnReport.setEnabled(false);
            if (recipe.isCopy()) {
                // Copia de favoritos: queda la calificación que tenía cuando el autor la borró
                btnReport.setVisibility(View.GONE);
                showAverage(recipe.getRatingAverage(), recipe.getRatingCount());
            }
            return;
        }

        showAverage(recipe.getRatingAverage(), recipe.getRatingCount());
        feedbackStore.load(recipe.getId(), (ok, message, feedback) -> {
            if (!isAdded()) return;
            if (feedback != null) applyFeedback(feedback);
        });

        rbRating.setOnRatingBarChangeListener((bar, rating, fromUser) -> {
            if (!fromUser || rating < 1) return;
            feedbackStore.rate(recipe.getId(), Math.round(rating), (ok, message, feedback) -> {
                if (!isAdded()) return;
                if (feedback != null) applyFeedback(feedback);
                Toast.makeText(requireContext(), message, Toast.LENGTH_SHORT).show();
            });
        });

        btnReport.setOnClickListener(v -> showReportDialog());
    }

    private void applyFeedback(RecipeFeedbackStore.Feedback feedback) {
        showSaved(feedback.saved);
        if (feedback.myRating > 0) rbRating.setRating(feedback.myRating);
        recipe.setRating(feedback.average, feedback.total);
        showAverage(feedback.average, feedback.total);
        if (feedback.reported) {
            btnReport.setEnabled(false);
            btnReport.setAlpha(0.4f);
            btnReport.setContentDescription("Ya reportaste esta receta");
        }
    }

    private void showAverage(double average, int total) {
        if (tvRatingLabel == null) return;
        tvRatingLabel.setText(total > 0
                ? String.format(Locale.getDefault(), "Valoración: %.1f (%d %s)",
                        average, total, total == 1 ? "voto" : "votos")
                : "Sin calificaciones");
    }

    private void showReportDialog() {
        final int[] selected = {-1};
        AlertDialog dialog = new MaterialAlertDialogBuilder(requireContext())
                .setTitle("¿Por qué reportas esta receta?")
                .setSingleChoiceItems(REPORT_REASONS, -1, (d, which) -> {
                    selected[0] = which;
                    ((AlertDialog) d).getButton(AlertDialog.BUTTON_POSITIVE).setEnabled(true);
                })
                .setNegativeButton("Cancelar", null)
                .setPositiveButton("Reportar", (d, w) -> {
                    if (selected[0] < 0) return;
                    feedbackStore.report(recipe.getId(), REPORT_REASONS[selected[0]], (ok, message, feedback) -> {
                        if (!isAdded()) return;
                        if (feedback != null) applyFeedback(feedback);
                        Toast.makeText(requireContext(), message, Toast.LENGTH_LONG).show();
                    });
                })
                .create();
        dialog.setOnShowListener(d -> dialog.getButton(AlertDialog.BUTTON_POSITIVE).setEnabled(false));
        dialog.show();
    }

    private void displayMacros() {
        if (recipe == null) return;
        
        int portions = recipe.getPortionsCount();
        double calPerPortion = recipe.getCalories() / portions;
        double protPerPortion = recipe.getProtein() / portions;
        double fatsPerPortion = recipe.getFats() / portions;
        double carbsPerPortion = recipe.getCarbs() / portions;

        String summary = String.format("Valores por Porción (%d porciones):\nCalorías: %.1f kcal | Prot: %.1f g | Grasas: %.1f g | Carb: %.1f g",
                portions, calPerPortion, protPerPortion, fatsPerPortion, carbsPerPortion);
        
        tvMacros.setText(summary);
    }

    private void calculateMacrosForRecipe() {
        String ingredients = recipe.getIngredients();
        if (ingredients == null || ingredients.isEmpty()) return;

        List<NutritionViewModel.IngredientData> ingredientDataList = new ArrayList<>();
        String[] lines = ingredients.split("\n");
        
        for (String line : lines) {
            if (line.trim().isEmpty()) continue;
            
            // Expected format: "- QTY UNIT de NAME"
            try {
                String content = line.substring(2); // Remove "- "
                // Límite 2: "Pechuga de pollo" no debe cortarse en el segundo " de "
                String[] parts = content.split(" de ", 2);
                if (parts.length < 2) continue;
                
                String name = parts[1].trim();
                // Limpiar el sufijo del tipo de ingrediente si existe, ej: "Pollo (Ingrediente Principal)" -> "Pollo"
                name = name.replaceAll("\\s*\\(.*\\)", "").trim();
                String qtyPart = parts[0].trim();
                
                double grams = 0;
                boolean isToTaste = false;
                
                if (qtyPart.toLowerCase().contains("al gusto")) {
                    isToTaste = true;
                } else {
                    // Extract numeric part and unit
                    String numericStr = qtyPart.replaceAll("[^0-9.]", "");
                    if (!numericStr.isEmpty()) {
                        grams = Double.parseDouble(numericStr);
                        
                        // Basic conversion to grams
                        String unit = qtyPart.toLowerCase();
                        if (unit.contains("kg") || unit.contains("kilogramo")) grams *= 1000;
                        else if (unit.contains("taza")) grams *= 240;
                        else if (unit.contains("cucharada")) grams *= 15;
                        else if (unit.contains("cucharadita")) grams *= 5;
                        else if (unit.contains("litro")) grams *= 1000; // "ml" se queda igual (1 ml ≈ 1 g)
                        // grams (gr) or piezas (assume 100g each if not specified better)
                        else if (unit.contains("pieza")) grams *= 100; 
                    }
                }
                
                ingredientDataList.add(new NutritionViewModel.IngredientData(name, grams, isToTaste));
                
            } catch (Exception e) {
                // Skip problematic lines
            }
        }

        if (!ingredientDataList.isEmpty()) {
            nutritionViewModel.calculateTotalNutrition(ingredientDataList);
        } else {
            tvMacros.setText("Información nutricional no disponible");
        }
    }
}
