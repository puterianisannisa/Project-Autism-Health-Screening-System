<label>Child's name <input name="child_name" value="{{ $item?->child_name }}" required></label>
<label>Date of birth <input type="date" name="birth_date" value="{{ $item?->birth_date->format('Y-m-d') }}" required></label>
<label>Gender
    <select name="gender">
        <option value="male" @selected($item?->gender === 'male')>Male</option>
        <option value="female" @selected($item?->gender === 'female')>Female</option>
    </select>
</label>
